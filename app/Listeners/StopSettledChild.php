<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Jobs\StopSettledSubagentSession;
use App\Contracts\Events\Listener;
use App\Events\Agents\SubagentJobSettled;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Once a job's end commits, the child's session bound to it is stopped.
 */
final readonly class StopSettledChild implements Listener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(SubagentJobSettled $event): void
    {
        $this->jobs->dispatch(new StopSettledSubagentSession($event->jobId));
    }
}
