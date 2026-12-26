<?php

/**
 * The scheduled docs sync: asks GitHub for Teme's newest release and hands
 * it to DocsSync. A release GitHub can't be read for changes nothing.
 *
 * @package TemecmsSite
 * @since   1.2.0
 * @license MIT
 */

declare(strict_types=1);

namespace Temecms\Site\Docs;

use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;

/**
 * The handler of the plugin's `docs-sync` job.
 *
 * @since 1.2.0
 */
final readonly class DocsSyncJob implements JobHandler
{
    /** The job's key, as teme-plugin.json declares it. */
    public const string KEY = 'docs-sync';

    public function __construct(private TemeRepository $teme, private DocsSync $sync) {}

    /** @since 1.2.0 */
    public function handle(JobContext $context): void
    {
        $tag = $this->teme->newestRelease();
        $report = $this->sync->run($tag, $context->personId(), fn (int $done, int $total) => $context->progress($done, $total, 'Making the pages'));
        $context->summary($report->summary($tag));
    }
}
