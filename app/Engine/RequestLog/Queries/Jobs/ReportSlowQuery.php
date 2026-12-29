<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use App\Engine\RequestLog\Queries\SlowQueryPlan;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\ConnectionInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes a new kind of slow query in the system log, and raises that it was found.
 */
final readonly class ReportSlowQuery implements Job, ShouldQueue
{
    /**
     * @param  SlowQueryFound  $found
     * @param  Option<string>  $statement  the full statement before the log text is shortened
     */
    public function __construct(public SlowQueryFound $found, public Option $statement = new None()) {}

    /**
     * Logs the query and raises that it was found.
     */
    public function handle(
        LoggerInterface $log,
        Dispatcher $events,
        ConnectionInterface $database,
        SlowQueryPlan $plan,
    ): void {
        $statement = $this->statement->getOrElse($this->found->sql);

        if (! $plan->isExpensive($database, $statement)) {
            return;
        }

        $log->warning("Slow query: {$this->found->sql}", [
            'milliseconds' => $this->found->milliseconds,
            'place' => $this->found->place,
        ]);

        $events->dispatch($this->found);
    }
}
