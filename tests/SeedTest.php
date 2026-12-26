<?php

/**
 * The seed's steps on a test site: what each makes, that a second run
 * changes nothing, that it stops before writing when it can't run, and
 * that it leaves what a site already has alone.
 *
 * @package TemecmsSite
 * @since   1.0.0
 * @license MIT
 */

declare(strict_types=1);

use App\Domain\Contents\Models\Content;
use App\Domain\Contents\Operations\CreateDraft;
use App\Domain\Contents\Operations\Input\CreateDraftInput;
use App\Domain\Contents\Operations\Input\PublishRevisionInput;
use App\Domain\Contents\Operations\Input\SaveDraftInput;
use App\Domain\Contents\Operations\PublishRevision;
use App\Domain\Contents\Operations\SaveDraft;
use App\Domain\Fields\FieldRegistry;
use App\Domain\Hooks\Payloads;
use App\Domain\Media\Models\Media;
use App\Domain\Menus\Models\Navigation;
use App\Domain\Menus\Models\NavigationItem;
use App\Domain\Taxonomy\Models\Term;
use App\Domain\Types\ContentTypeRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Teme\Contracts\Settings\SettingsReader;
use Teme\Testing\Acting;
use Teme\Testing\TemeTestCase;

require_once __DIR__.'/Support/helpers.php';
require_once dirname(__DIR__).'/seed/steps.php';

uses(TemeTestCase::class);

/** Every step, in order. */
const TEMECMS_SITE_ALL = ['media', 'theme', 'content', 'regions', 'menus', 'settings', 'addresses', 'activate'];

beforeEach(function (): void {
    $this->admin = $this->person('administrator');
    $this->state = sys_get_temp_dir().'/temecms-site-seed-'.bin2hex(random_bytes(6)).'.json';
    $this->seed = fn (array $steps, array $force = []): array => temecms_site_seed($steps, $this->admin->id, $this->state, $force);
});

afterEach(function (): void {
    @unlink($this->state);
});

/** The plain text of a stored Tiptap document. */
function temecmsSiteText(array $node): string
{
    $text = (string) ($node['text'] ?? '');
    foreach ($node['content'] ?? [] as $child) {
        $text .= temecmsSiteText($child).' ';
    }

    return $text;
}

it('runs its steps in one fixed order', function (): void {
    expect(temecms_site_seed_steps())->toBe(TEMECMS_SITE_ALL);
});

it('stops before it starts when no step or an unknown step is named', function (array $steps): void {
    expect(fn () => ($this->seed)($steps))->toThrow(TemecmsSiteSeedStopped::class, 'Name the steps to run');
})->with([[[]], [['types']], [['content', 'fields']]]);

it('stops on a user who is not an administrator', function (): void {
    $editor = $this->person('editor');

    expect(fn () => temecms_site_seed(['media'], $editor->id, $this->state))->toThrow(TemecmsSiteSeedStopped::class, 'isn\'t an administrator');
});

it('stops, writing nothing, when the plugin’s types are missing', function (): void {
    $before = Content::query()->count();

    expect(fn () => ($this->seed)(['content']))->toThrow(TemecmsSiteSeedStopped::class, 'Enable the temecms-site plugin');
    expect(Content::query()->count())->toBe($before);
});

it('names only pictures and items it holds, and nothing out of date', function (): void {
    $content = temecmsSiteJson('seed/content.json');
    $text = (string) json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    preg_match_all('~"seed:([a-z0-9-]+)"~', $text, $pictures);
    preg_match_all('~teme:seed/([a-z]+:[a-z0-9-]+)~', $text, $links);
    $items = array_map(fn (array $item): string => $item['type'].':'.$item['key'], [...$content['pages'], ...$content['posts'], ...$content['themes']]);

    expect(array_diff($pictures[1], array_keys($content['media'])))->toBe([])
        ->and(array_diff($links[1], $items))->toBe([])
        ->and(array_map(fn (string $file): string => basename($file, '.png'), glob(temecmsSiteRoot().'/seed/media/*.png')))->toEqualCanonicalizing(array_keys($content['media']));
    unset($content['posts']); // the posts say what was true on their day
    expect(json_encode($content, JSON_UNESCAPED_UNICODE))->not->toMatch('/alpha|Teme 1\.x|in preparation|being written|Follow the build/i');
});

it('uploads its pictures once, with their alt text, and keeps its state in storage', function (): void {
    $made = ($this->seed)(['media']);
    $state = json_decode((string) file_get_contents($this->state), true);

    expect($made)->toBe(['media' => 8])
        ->and($state['media'])->toHaveCount(8)
        ->and(Media::query()->whereKey($state['media']['backups'])->value('alt'))->not->toBe('')
        ->and(glob(temecmsSiteRoot().'/seed/*.json'))->toBe([temecmsSiteRoot().'/seed/content.json'])
        ->and(($this->seed)(['media']))->toBe([]);
});

it('loads the whole site, then changes nothing on a second run', function (): void {
    temecmsSiteTypes($this, $this->admin);
    $this->theme(temecmsSiteTheme())->activate();

    $made = ($this->seed)(TEMECMS_SITE_ALL);
    $state = json_decode((string) file_get_contents($this->state), true);
    $faq = Content::query()->findOrFail($state['content']['page:faq']);
    $post = Content::query()->where('type', 'post')->where('slug', 'whats-new-since-teme-10')->firstOrFail();
    $settings = app(SettingsReader::class);

    expect($made['published'])->toBe(11)
        ->and($made['regions'])->toBe(3)
        ->and(temecmsSiteText($faq->publishedRevision->document))->toContain('Can I use it now?')
        ->and($post->published_at->format('Y-m-d'))->toBe('2026-12-08')
        ->and(Term::query()->whereKey($post->publishedRevision->terms)->pluck('name')->all())->toBe(['News'])
        ->and(json_encode($post->publishedRevision->fields))->toContain($state['media']['post-since-1-0'])
        ->and($this->fetch('/whats-new-since-teme-10/')->getContent())->toContain('Large sites in parts.')->toContain('Nineteen releases in three weeks')
        ->and($this->fetch('/teme-cms-1-0/')->getContent())->toContain('Today Teme CMS reaches 1.0.')
        ->and($this->fetch('/submit/')->getContent())->toContain('action="/temecms-site/submit-package"')
        ->and($this->fetch('/')->getContent())->toContain('newsrooms, magazines and writers')
        ->and($settings->get('addresses', 'front_page_id'))->toBe($state['content']['page:home'])
        ->and(($this->seed)(TEMECMS_SITE_ALL))->toBe([]);
})->skip(fn (): bool => temecmsSiteTheme() === null, 'needs TEMECMS_THEME, a copy of the TemeCMS theme');

it('leaves a published item, a region and a filled menu alone unless their kind is forced', function (): void {
    temecmsSiteTypes($this, $this->admin);
    $this->theme(temecmsSiteTheme())->activate();
    ($this->seed)(TEMECMS_SITE_ALL);
    $state = json_decode((string) file_get_contents($this->state), true);

    $faq = Content::query()->findOrFail($state['content']['page:faq']);
    (new Acting)->as($this->admin, function () use ($faq): void {
        app(SaveDraft::class)->execute(new SaveDraftInput($faq->id, 'Our own questions', ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Ours.']]]]], [], (string) $faq->working_revision_id, (string) $this->admin->id));
        $faq->refresh();
        app(PublishRevision::class)->execute(new PublishRevisionInput($faq->id, (string) $faq->working_revision_id, (string) $this->admin->id));
    }, 'Editing the FAQ');
    $header = Navigation::query()->where('name', 'TemeCMS: Header')->firstOrFail();
    $items = NavigationItem::query()->where('navigation_id', $header->id)->count();

    expect(($this->seed)(['content', 'regions', 'menus']))->toBe([])
        ->and($faq->fresh()->title)->toBe('Our own questions')
        ->and(NavigationItem::query()->where('navigation_id', $header->id)->count())->toBe($items)
        ->and(($this->seed)(['content'], ['page']))->toHaveKey('published')
        ->and($faq->fresh()->title)->toBe('Questions, answered plainly.');
})->skip(fn (): bool => temecmsSiteTheme() === null, 'needs TEMECMS_THEME, a copy of the TemeCMS theme');

it('takes over the types the old theme seed made, renaming them and keeping their items and field values', function (): void {
    $this->artisan('teme:types:import', ['file' => temecmsSiteRoot().'/tests/Support/old-theme-types.json'])->assertExitCode(0);
    // As the old seed stored them, before Teme refused a type named after an admin screen.
    DB::table('content_type_definitions')->where('key', 'plugin')->update(['definition' => DB::raw("jsonb_set(definition, '{plural}', '\"Plugins\"')")]);
    DB::table('content_type_definitions')->where('key', 'theme')->update(['definition' => DB::raw("jsonb_set(definition, '{plural}', '\"Themes\"')")]);
    $guide = (new Acting)->as($this->admin, fn (): Content => app(CreateDraft::class)->execute(new CreateDraftInput('doc', 'A guide the old seed made', ['type' => 'doc', 'content' => [['type' => 'paragraph']]], ['01JQ0TEMECMSSXTE0QDGR0VP00' => 'Install'], (string) $this->admin->id)), 'Writing a guide');
    $guide = $this->publish(Payloads::item($guide), 'doc');

    temecmsSiteRelease();
    $this->plugin(temecmsSiteRoot())->enable($this->admin);
    $types = app(ContentTypeRegistry::class);

    expect($types->get('plugin')->plural)->toBe('Plugin directory')
        ->and($types->get('plugin')->singular)->toBe('Plugin listing')
        ->and($types->get('theme')->plural)->toBe('Theme directory')
        ->and($types->get('doc')->plural)->toBe('Documentation')
        ->and(app(FieldRegistry::class)->find('01JQ0TEMECMSSXTE0QDGR0VP00')?->handle)->toBe('group')
        ->and(Content::query()->findOrFail($guide->id)->workingRevision->fields)->toMatchArray(['01JQ0TEMECMSSXTE0QDGR0VP00' => 'Install'])
        ->and($this->fetch($guide->url)->status())->toBe(200);
})->skip(fn (): bool => ! temecmsSiteSocket(), 'needs a Teme that reads contributes.types and offers the directory’s doors');

it('runs as a script from the Teme install’s folder, and exits non-zero with the reason it stopped', function (): void {
    $script = temecmsSiteRoot().'/seed/seed.php';

    $elsewhere = Process::path(sys_get_temp_dir())->run([PHP_BINARY, $script, 'media']);
    $unknown = Process::path(base_path())->run([PHP_BINARY, $script, 'types', 'media']);

    expect($elsewhere->exitCode())->toBe(1)
        ->and($elsewhere->errorOutput())->toContain("Run the seed from the Teme install's folder")
        ->and($unknown->exitCode())->toBe(1)
        ->and($unknown->errorOutput())->toContain('Name the steps to run, from: media theme content regions menus settings addresses activate. Unknown: types.');
});

