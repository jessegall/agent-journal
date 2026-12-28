<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Psr\Log\LoggerInterface;

/**
 * Writes a new kind of slow query in the system log, and raises that it was found.
 */
final readonly class ReportSlowQuery implements Job, ShouldQueue
{
    public function __construct(public SlowQueryFound $found) {}

    /**
     * Logs the query and raises that it was found.
     */
    public function handle(LoggerInterface $log, Dispatcher $events): void
    {
        $log->warning("Slow query: {$this->found->sql}", [
            'milliseconds' => $this->found->milliseconds,
            'place' => $this->found->place,
        ]);

        $events->dispatch($this->found);
    }
}
