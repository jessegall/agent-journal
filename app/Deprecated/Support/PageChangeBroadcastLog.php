<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Http\Events\AgentActivityChanged;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use Carbon\CarbonImmutable;
use Illuminate\Queue\Events\JobProcessing;
use Psr\Log\LoggerInterface;

/**
 * Logs each queued page change as the queue starts broadcasting it, with how long it waited since it was queued, so
 * a broadcast delay can be told apart from the browser's own reading time.
 *
 * @deprecated
 */
final readonly class PageChangeBroadcastLog
{
    public const string MESSAGE = 'A page change is being broadcast.';

    public function __construct(private LoggerInterface $log) {}

    public function record(JobProcessing $reading): void
    {
        if (! $this->isPageBroadcast($reading)) {
            return;
        }

        $queuedAt = (int) $reading->job->payload()['createdAt'];

        $this->log->info(self::MESSAGE, [
            'job' => $reading->job->uuid(),
            'queue' => $reading->job->getQueue(),
            'waited_seconds' => max(0, CarbonImmutable::now()->getTimestamp() - $queuedAt),
        ]);
    }

    private function isPageBroadcast(JobProcessing $reading): bool
    {
        return in_array($reading->job->resolveName(), [LiveValueInvalidated::class, AgentActivityChanged::class], true);
    }
}
