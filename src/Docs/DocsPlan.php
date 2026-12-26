<?php

/**
 * Where each of Teme's guides stands on temecms.com: its guide, its group,
 * its place there and its address, from the guide's path in Teme's
 * repository alone. The addresses the site had before the sync are kept.
 *
 * @package TemecmsSite
 * @since   1.2.0
 * @license MIT
 */

declare(strict_types=1);

namespace Temecms\Site\Docs;

/**
 * The docs' arrangement. A guide added to Teme needs no change here: it goes
 * last in its folder's group, under an address made from its path.
 *
 * @since 1.2.0
 */
final class DocsPlan
{
    /**
     * Each group in the order the docs show them: its guide, its name, the
     * folders whose pages go there, and the pages that come first, in order.
     *
     * @var list<array{guide: string, group: string, folders: list<string>, pages: list<string>}>
     */
    private const array GROUPS = [
        ['guide' => 'editors', 'group' => 'Getting started', 'folders' => [], 'pages' => ['docs/guides/editors/signing-in.md', 'docs/guides/editors/your-account.md']],
        ['guide' => 'editors', 'group' => 'Writing and publishing', 'folders' => [], 'pages' => ['docs/guides/editors/writing.md', 'docs/guides/editors/publishing.md', 'docs/guides/editors/revisions-and-preview.md']],
        ['guide' => 'editors', 'group' => 'Moving here', 'folders' => [], 'pages' => ['docs/guides/editors/import-from-a-live-site.md', 'docs/guides/editors/import-from-an-export-file.md']],
        ['guide' => 'editors', 'group' => 'Looking after the site', 'folders' => ['docs/guides/editors/'], 'pages' => ['docs/guides/editors/lists.md', 'docs/guides/editors/media.md', 'docs/guides/editors/organising.md', 'docs/guides/editors/comments.md', 'docs/guides/editors/redirects.md', 'docs/guides/editors/settings.md', 'docs/guides/editors/plugins-and-themes.md', 'docs/guides/editors/page-cache.md', 'docs/guides/editors/status-banners.md', 'docs/guides/editors/backups.md']],
        ['guide' => 'operators', 'group' => 'Install', 'folders' => [], 'pages' => ['docs/guides/operators/install.md', 'docs/guides/operators/configure.md', 'docs/guides/operators/database.md', 'docs/guides/operators/sizing.md']],
        ['guide' => 'operators', 'group' => 'HTTPS and platforms', 'folders' => ['docs/guides/operators/platforms/'], 'pages' => ['docs/guides/operators/proxies-and-https.md', 'docs/guides/operators/cloudflare.md', 'docs/guides/operators/platforms/dokploy.md', 'docs/guides/operators/platforms/stackstead.md', 'docs/guides/operators/platforms/coolify.md', 'docs/guides/operators/platforms/plain-vps.md', 'docs/guides/operators/platforms/one-container.md']],
        ['guide' => 'operators', 'group' => 'Keep it safe and current', 'folders' => ['docs/guides/operators/'], 'pages' => ['docs/guides/operators/backups.md', 'docs/guides/operators/updates.md', 'docs/guides/operators/restore-and-moving.md', 'docs/guides/operators/bring-a-site-from-a-backup.md', 'docs/guides/operators/troubleshooting.md', 'docs/guides/operators/migration-runbook.md', 'docs/guides/operators/extensions.md', 'docs/guides/operators/object-storage.md', 'docs/guides/operators/meaning.md', 'docs/guides/operators/management-api.md']],
        ['guide' => 'developers', 'group' => 'Start building', 'folders' => ['docs/guides/developers/start/', 'docs/guides/developers/'], 'pages' => ['docs/guides/developers/README.md', 'docs/guides/developers/start/plugin-or-theme.md', 'docs/guides/developers/start/plugin-handbook.md', 'docs/guides/developers/start/theme-handbook.md', 'docs/guides/developers/start/first-plugin.md', 'docs/guides/developers/start/first-theme.md', 'docs/guides/developers/start/development-site.md', 'docs/guides/developers/concepts/manifest.md', 'docs/guides/developers/concepts/hooks.md', 'docs/guides/developers/concepts/operations.md', 'docs/guides/developers/start/code-standards.md', 'docs/guides/developers/testing.md', 'docs/guides/developers/rules/plugins-and-themes.md', 'docs/guides/developers/start/publishing.md', 'docs/guides/developers/for-agents.md']],
        ['guide' => 'developers', 'group' => 'Themes', 'folders' => ['docs/guides/developers/themes/'], 'pages' => ['docs/guides/developers/themes/template-data.md', 'docs/guides/developers/themes/components.md', 'docs/guides/developers/themes/regions.md', 'docs/guides/developers/themes/blocks.md', 'docs/guides/developers/themes/tokens-and-styles.md']],
        ['guide' => 'developers', 'group' => 'Plugins', 'folders' => ['docs/guides/developers/plugins/'], 'pages' => ['docs/guides/developers/plugins/settings.md', 'docs/guides/developers/plugins/tables.md', 'docs/guides/developers/plugins/admin-area.md', 'docs/guides/developers/plugins/pages.md', 'docs/guides/developers/plugins/content-read.md', 'docs/guides/developers/plugins/content-write.md', 'docs/guides/developers/plugins/jobs.md', 'docs/guides/developers/plugins/worker-safety.md']],
        ['guide' => 'developers', 'group' => 'Outside services', 'folders' => ['docs/guides/developers/outside/'], 'pages' => []],
        ['guide' => 'developers', 'group' => 'References, generated from the code', 'folders' => ['docs/reference/'], 'pages' => ['docs/reference/theme.md', 'docs/reference/settings.md', 'docs/reference/fields.md', 'docs/reference/cards.md', 'docs/reference/hooks.md', 'docs/reference/export.md', 'docs/reference/plugin-manifest.md', 'docs/reference/theme-manifest.md']],
    ];

    /**
     * The addresses the site gave these guides before the sync.
     *
     * @var array<string, string>
     */
    private const array KEPT = [
        'docs/guides/developers/README.md' => 'the-developers-guide',
        'docs/guides/developers/start/plugin-handbook.md' => 'the-plugin-handbook',
        'docs/guides/developers/start/theme-handbook.md' => 'the-theme-handbook',
        'docs/guides/developers/plugins/kit.md' => 'the-component-kit',
        'docs/guides/developers/outside/read-api.md' => 'read-api-reference',
        'docs/guides/editors/your-account.md' => 'your-account-and-notifications',
        'docs/guides/editors/writing.md' => 'writing-formatting-images-and-cards',
        'docs/guides/editors/publishing.md' => 'saving-review-scheduling-and-publishing',
        'docs/guides/editors/lists.md' => 'the-lists-find-edit-trash-and-bring-back',
        'docs/guides/editors/organising.md' => 'categories-tags-menus-and-regions',
        'docs/guides/editors/page-cache.md' => 'the-page-cache',
        'docs/guides/editors/status-banners.md' => 'the-banners-at-the-top-of-the-admin',
        'docs/guides/editors/backups.md' => 'are-the-backups-safe',
        'docs/guides/editors/import-from-a-live-site.md' => 'importing-another-site',
        'docs/guides/editors/plugins-and-themes.md' => 'themes-and-plugins',
        'docs/guides/operators/configure.md' => 'configuring-teme',
        'docs/guides/operators/database.md' => 'the-database',
        'docs/guides/operators/sizing.md' => 'sizing-a-server',
        'docs/guides/operators/cloudflare.md' => 'cloudflare-in-front-of-teme',
        'docs/guides/operators/platforms/dokploy.md' => 'running-teme-on-dokploy',
        'docs/guides/operators/platforms/coolify.md' => 'running-teme-on-coolify',
        'docs/guides/operators/platforms/stackstead.md' => 'running-teme-on-stackstead',
        'docs/guides/operators/platforms/plain-vps.md' => 'running-teme-on-a-plain-vps',
        'docs/guides/operators/updates.md' => 'updating-and-rolling-back',
        'docs/guides/operators/restore-and-moving.md' => 'restoring-moving-and-exporting',
        'docs/guides/operators/migration-runbook.md' => 'the-migration-runbook',
        'docs/reference/theme.md' => 'theme-reference',
        'docs/reference/settings.md' => 'settings-reference',
        'docs/reference/fields.md' => 'fields-reference',
        'docs/reference/cards.md' => 'cards-reference',
        'docs/reference/export.md' => 'export-format-reference',
        'docs/reference/hooks.md' => 'hook-reference',
    ];

    /**
     * The pages the docs hold, of the paths given, in the order they are
     * shown: every guide and reference, but for the folders' own indexes and
     * what is too large for a page. The developers' index is a guide itself.
     *
     * @param  array<string, array{sha: string, size: int}>  $files  every file of the repository, by path
     *
     * @return array<string, array{guide: string, group: string, order: int, slug: string}> by path
     *
     * @since 1.2.0
     */
    public static function pages(array $files): array
    {
        $left = [];

        foreach ($files as $path => $file) {
            if (($path === 'docs/guides/developers/README.md' || preg_match('~^docs/(?:guides/(?:editors|operators|developers)|reference)/(?!examples/)(?:[a-z0-9-]+/)*[a-z0-9-]+\.md$~', $path) === 1) && $file['size'] <= MarkdownPage::MOST_BYTES) {
                $left[$path] = true;
            }
        }

        $first = array_merge(...array_column(self::GROUPS, 'pages'));
        $found = [];

        foreach (self::GROUPS as $at => $group) {
            $pages = array_values(array_filter($group['pages'], fn (string $path): bool => isset($left[$path])));

            foreach (array_keys($left) as $path) {
                if (! in_array($path, $first, true) && self::home($path) === $at) {
                    $pages[] = $path;
                }
            }

            foreach ($pages as $order => $path) {
                $found[$path] = ['guide' => $group['guide'], 'group' => $group['group'], 'order' => $order + 1, 'slug' => self::slug($path)];
            }
        }

        return $found;
    }

    /** The group whose folder holds this page most closely, by its place in GROUPS. */
    private static function home(string $path): ?int
    {
        $best = null;
        $length = 0;

        foreach (self::GROUPS as $at => $group) {
            foreach ($group['folders'] as $folder) {
                if (str_starts_with($path, $folder) && strlen($folder) > $length) {
                    [$best, $length] = [$at, strlen($folder)];
                }
            }
        }

        return $best;
    }

    /** The last part of a page's address: the one it had, or its file's name with its folder where another guide may share it. */
    private static function slug(string $path): string
    {
        if (isset(self::KEPT[$path])) {
            return self::KEPT[$path];
        }

        $name = basename($path, '.md');
        $folder = basename(dirname($path));

        return match (true) {
            str_starts_with($path, 'docs/reference/') => $name.'-reference',
            str_starts_with($path, 'docs/guides/developers/') && $folder !== 'developers' && $folder !== 'start' => $folder.'-'.$name,
            default => $name,
        };
    }
}
