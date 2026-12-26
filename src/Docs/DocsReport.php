<?php

/**
 * What one run of the docs sync did, for its job's closing line.
 *
 * @package TemecmsSite
 * @since   1.2.0
 * @license MIT
 */

declare(strict_types=1);

namespace Temecms\Site\Docs;

/**
 * The pages a run made, changed, left and couldn't make.
 *
 * @since 1.2.0
 */
final class DocsReport
{
    /** @var list<string> */
    public array $created = [];

    /** @var list<string> */
    public array $updated = [];

    /** @var list<string> */
    public array $unchanged = [];

    /** @var list<string> */
    public array $withdrawn = [];

    /** @var array<string, string> why, by path */
    public array $skipped = [];

    /** @since 1.2.0 */
    public function summary(string $tag): string
    {
        $line = "Docs of Teme {$tag}: ".count($this->created).' made, '.count($this->updated).' changed, '.count($this->unchanged).' as they were, '.count($this->withdrawn).' taken back to drafts.';

        foreach ($this->skipped as $path => $why) {
            return $line.' '.count($this->skipped)." not made; the first is {$path}: {$why}";
        }

        return $line;
    }
}
