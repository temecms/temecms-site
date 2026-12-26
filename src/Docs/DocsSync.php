<?php

/**
 * Makes the Documentation the guides of one release of Teme: a page for each
 * guide, found again by the guide's path, made or changed only through
 * Teme's content and media doors, and left alone when nothing changed.
 *
 * @package TemecmsSite
 * @since   1.2.0
 * @license MIT
 */

declare(strict_types=1);

namespace Temecms\Site\Docs;

use Closure;
use JsonException;
use RuntimeException;
use Teme\Contracts\Content\ContentReader;
use Teme\Contracts\Content\ContentWriter;
use Teme\Contracts\Content\ItemChanges;
use Teme\Contracts\Content\ItemQuery;
use Teme\Contracts\Content\ItemRef;
use Teme\Contracts\Content\NewItem;
use Teme\Contracts\Content\QueueQuery;
use Teme\Contracts\Content\ReadRefused;
use Teme\Contracts\Content\WriteRefused;
use Teme\Contracts\Media\MediaWriter;
use Temecms\Site\Directory\ReadmeToDocument;

/**
 * Running it twice for one release changes nothing the second time.
 *
 * @since 1.2.0
 */
final readonly class DocsSync
{
    /** Raised when a page made from the same file would come out different, so every page is made again. */
    private const int MAKER = 1;

    /** Teme's words for how far a guide is proved, and the field's. */
    private const array PROOF = ['ci' => 'ci', 'tests' => 'tests', 'run' => 'dokploy', 'unproved' => 'none'];

    private const string PICTURES = 'docs/screenshots/guides/';

    /** The fields that hold the menu, a part each, since one field takes 5,000 characters. */
    private const array TREE_FIELDS = ['docs_tree_1', 'docs_tree_2', 'docs_tree_3', 'docs_tree_4'];

    private const int MOST_PART = 4_900;

    public function __construct(
        private TemeRepository $teme,
        private ContentReader $reader,
        private ContentWriter $writer,
        private MediaWriter $media,
        private ReadmeToDocument $documents,
    ) {}

    /**
     * Brings the docs to this release.
     *
     * @param  Closure(int, int): void  $progress  hears how many of how many pages are done
     *
     * @throws RuntimeException when GitHub can't be read, before anything is changed
     *
     * @since 1.2.0
     */
    public function run(string $tag, string $personId, Closure $progress): DocsReport
    {
        $report = new DocsReport;
        $files = $this->teme->files($tag);
        $plan = DocsPlan::pages($files);

        // Fewer than this is a wrong answer, never the docs: nothing is taken down for it.
        if (count($plan) < 20) {
            throw new RuntimeException("{$tag} holds only ".count($plan).' guides, so nothing was changed.');
        }

        $existing = $this->existing($personId);
        $addresses = array_map(fn (array $place): string => "/docs/{$place['slug']}/", $plan);
        $read = [];

        // Read first, so a run GitHub breaks off changes nothing.
        foreach ($plan as $path => $place) {
            $found = $existing[$path] ?? $existing[$place['slug']] ?? null;

            if (($found['record']['sha'] ?? null) !== $files[$path]['sha'] || ($found['record']['maker'] ?? null) !== self::MAKER) {
                $read[$path] = MarkdownPage::read($this->teme->text($tag, $path));
            }
        }

        $pictures = $this->pictures($tag, $files);
        $tree = $this->tree($plan, $read, $existing);
        $done = 0;

        foreach ($plan as $path => $place) {
            $found = $existing[$path] ?? $existing[$place['slug']] ?? null;
            unset($existing[$path], $existing[$place['slug']]);

            try {
                $this->one($path, $place, $read[$path] ?? null, $found, $files[$path]['sha'], $addresses, $pictures, $tree, $tag, $personId, $report);
            } catch (WriteRefused|ReadRefused $refused) {
                $report->skipped[$path] = $refused->getMessage();
            }

            $progress(++$done, count($plan));
        }

        // What is left is a guide Teme no longer has, or a page that only said it was being written.
        foreach ($existing as $key => $old) {
            if ($old['ref']->status !== 'published' || ($old['record'] === null && ! $old['soon'])) {
                continue;
            }

            try {
                $this->writer->unpublish($old['ref'], $personId);
                $report->withdrawn[] = (string) $key;
            } catch (WriteRefused $refused) {
                $report->skipped[(string) $key] = $refused->getMessage();
            }
        }

        return $report;
    }

    /**
     * @param  array{guide: string, group: string, order: int, slug: string}  $place
     * @param  array{ref: ItemRef, record: array<string, mixed>|null, soon: bool, title: string}|null  $found
     * @param  array<string, string>  $addresses
     * @param  array<string, array{path: string, sha: string, label: string}>  $pictures
     * @param  array<string, string>  $tree  the menu's fields
     */
    private function one(string $path, array $place, ?MarkdownPage $page, ?array $found, string $sha, array $addresses, array $pictures, array $tree, string $tag, string $personId, DocsReport $report): void
    {
        $record = $found['record'] ?? null;
        $fields = ['guide' => $place['guide'], 'group' => $place['group'], 'order' => $place['order'], 'soon' => false, ...$tree];
        $mark = md5(implode('', $tree).json_encode($place, JSON_THROW_ON_ERROR));

        if ($page === null && $found !== null) {
            if (($record['mark'] ?? null) === $mark && $found['ref']->status === 'published') {
                $report->unchanged[] = $path;

                return;
            }

            // The guide is the same, its place or the menu around it isn't.
            $this->writer->change($found['ref'], new ItemChanges(fields: [...$fields, 'docs_sync' => self::write([...(array) $record, 'mark' => $mark])]), $personId);
            $this->writer->publish($found['ref'], $personId);
            $report->updated[] = $path;

            return;
        }

        if ($page === null) {
            return;
        }

        $kept = is_array($record['pictures'] ?? null) ? $record['pictures'] : [];
        $shown = [];
        $body = $this->documents->convert($page->linked($path, $addresses, $tag));
        $picture = $this->picture($page, $pictures, $tag, $kept, $shown, $personId);

        if ($picture !== null) {
            $body['content'] = self::afterOpening($body['content'] ?? [], $picture);
        }

        $fields = [
            ...$fields,
            'excerpt' => $page->summary,
            'proof' => self::PROOF[$page->proved] ?? 'tests',
            'written_for' => $page->writtenFor,
            'edit_url' => "https://github.com/temecms/teme/edit/main/{$path}",
            'docs_sync' => self::write(['path' => $path, 'sha' => $sha, 'maker' => self::MAKER, 'mark' => $mark, 'pictures' => $shown]),
        ];

        if ($found === null) {
            $item = $this->writer->create(new NewItem(type: 'doc', title: $page->title, body: $body, fields: $fields, slug: $place['slug']), $personId);
            $this->writer->publish($item, $personId);
            $report->created[] = $path;

            return;
        }

        $this->writer->change($found['ref'], new ItemChanges(title: $page->title, body: $body, fields: $fields, slug: $place['slug']), $personId);
        $this->writer->publish($found['ref'], $personId);
        $report->updated[] = $path;
    }

    /**
     * The menu of the whole Documentation, as the theme draws it: each guide's
     * groups, each with its pages' titles and addresses in order, as JSON cut
     * into the fields that hold it.
     *
     * @param  array<string, array{guide: string, group: string, order: int, slug: string}>  $plan
     * @param  array<string, MarkdownPage>  $read
     * @param  array<string, array{ref: ItemRef, record: array<string, mixed>|null, soon: bool, title: string}>  $existing
     *
     * @return array<string, string> by field
     *
     * @throws RuntimeException when it outgrows its fields
     */
    private function tree(array $plan, array $read, array $existing): array
    {
        $groups = [];

        foreach ($plan as $path => $place) {
            $title = isset($read[$path]) ? $read[$path]->title : ($existing[$path]['title'] ?? $existing[$place['slug']]['title'] ?? '');
            $groups[$place['guide'].'|'.$place['group']][] = [$title, $place['slug']];
        }

        $tree = [];

        foreach ($groups as $key => $pages) {
            [$guide, $group] = explode('|', $key, 2);
            $tree[] = ['guide' => $guide, 'group' => $group, 'pages' => $pages];
        }

        $parts = self::parts(self::write($tree));

        if (count($parts) > count(self::TREE_FIELDS)) {
            throw new RuntimeException('The docs’ menu is too long for its fields, so nothing was changed.');
        }

        return array_combine(self::TREE_FIELDS, array_pad($parts, count(self::TREE_FIELDS), ''));
    }

    /**
     * The menu's JSON in pieces a field can hold. A field drops the spaces at
     * its ends, so none is cut beside one.
     *
     * @return list<string>
     */
    private static function parts(string $json): array
    {
        $parts = [];

        while ($json !== '') {
            $length = min(self::MOST_PART, mb_strlen($json));

            while ($length < mb_strlen($json) && str_contains(mb_substr($json, $length - 1, 2), ' ')) {
                $length--;
            }

            $parts[] = mb_substr($json, 0, $length);
            $json = mb_substr($json, $length);
        }

        return $parts;
    }

    /** A block's ID in a document: a ULID, as the editor gives one. */
    private static function blockId(): string
    {
        $id = (string) random_int(0, 7);

        while (strlen($id) < 26) {
            $id .= '0123456789ABCDEFGHJKMNPQRSTVWXYZ'[random_int(0, 31)];
        }

        return $id;
    }

    /**
     * The pictures Teme takes of its own screens at each release, by the screen's route name.
     *
     * @param  array<string, array{sha: string, size: int}>  $files
     *
     * @return array<string, array{path: string, sha: string, label: string}>
     */
    private function pictures(string $tag, array $files): array
    {
        if (! isset($files[self::PICTURES.'index.json'])) {
            return [];
        }

        $index = json_decode($this->teme->text($tag, self::PICTURES.'index.json'), true);
        $pictures = [];

        foreach (is_array($index) ? $index : [] as $screen => $entry) {
            $path = self::PICTURES.(is_array($entry) && is_string($entry['light'] ?? null) ? $entry['light'] : '');

            if (isset($files[$path])) {
                $pictures[(string) $screen] = ['path' => $path, 'sha' => $files[$path]['sha'], 'label' => (string) ($entry['label'] ?? '')];
            }
        }

        return $pictures;
    }

    /**
     * The guide's first screen as an image card, or null when Teme pictures none of its screens.
     *
     * @param  array<string, array{path: string, sha: string, label: string}>  $pictures
     * @param  array<string, string>  $kept  media IDs by the picture's checksum, from the last run
     * @param  array<string, string>  $shown  the same, for this run's record
     *
     * @return array<string, mixed>|null
     */
    private function picture(MarkdownPage $page, array $pictures, string $tag, array $kept, array &$shown, string $personId): ?array
    {
        foreach ($page->screens as $screen) {
            $picture = $pictures[$screen] ?? null;

            if ($picture === null) {
                continue;
            }

            $alt = "Teme’s {$picture['label']} screen";

            try {
                $id = $kept[$picture['sha']] ?? $this->media->fromAddress(TemeRepository::address($tag, $picture['path']), $personId, $alt)->id;
            } catch (WriteRefused) {
                // A picture that can't be fetched is left out, never shown broken.
                return null;
            }

            $shown[$picture['sha']] = $id;

            return ['type' => 'image', 'attrs' => ['id' => self::blockId(), 'mediaId' => $id, 'alt' => $alt]];
        }

        return null;
    }

    /**
     * The blocks with this one after those that come before the first heading.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $block
     *
     * @return list<array<string, mixed>>
     */
    private static function afterOpening(array $blocks, array $block): array
    {
        $at = 0;

        while ($at < count($blocks) && $blocks[$at]['type'] !== 'heading') {
            $at++;
        }

        return [...array_slice($blocks, 0, $at), $block, ...array_slice($blocks, $at)];
    }

    /**
     * Every page of the Documentation, by the path it was made from, or by its address when the sync didn't make it.
     *
     * @return array<string, array{ref: ItemRef, record: array<string, mixed>|null, soon: bool, title: string}>
     */
    private function existing(string $personId): array
    {
        $refs = [];
        $after = null;

        do {
            $page = $this->reader->published(new ItemQuery(types: ['doc'], after: $after, limit: 200));

            foreach ($page->items as $ref) {
                $refs[$ref->id] = $ref;
            }

            $after = $page->next;
        } while ($after !== null);

        do {
            $queue = $this->reader->queue(new QueueQuery(types: ['doc'], after: $after, limit: 200), $personId);

            foreach ($queue->items as $queued) {
                $refs[$queued->item->id] ??= $queued->item;
            }

            $after = $queue->next;
        } while ($after !== null);

        $found = [];

        foreach ($refs as $ref) {
            $draft = $this->reader->draft($ref->id, $personId);
            $record = self::record($draft->fields['docs_sync'] ?? null);
            $found[$record['path'] ?? $draft->slug] = ['ref' => $ref, 'record' => $record, 'soon' => ($draft->fields['soon'] ?? false) === true, 'title' => $ref->title];
        }

        return $found;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function record(mixed $value): ?array
    {
        try {
            $record = is_string($value) && $value !== '' ? json_decode($value, true, 8, JSON_THROW_ON_ERROR) : null;
        } catch (JsonException) {
            return null;
        }

        return is_array($record) && is_string($record['path'] ?? null) ? $record : null;
    }

    /**
     * @param  array<mixed>  $value
     */
    private static function write(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
