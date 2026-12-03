<?php

declare(strict_types=1);

namespace App\Agents\Listeners;

use App\Agents\Events\SubagentJobSettled;
use App\Agents\Jobs\StopSettledSubagentSession;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\RequestKey;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Once a job's end commits, the child's session bound to it is stopped.
 */
final readonly class StopSettledChild implements Listener
{
    public function __construct(private Dispatcher $jobs, private RequestKey $keys) {}

    public function handle(SubagentJobSettled $event): void
    {
        $this->keys->forPart(
            "subagent-stop-{$event->jobId}",
            fn () => $this->jobs->dispatch(new StopSettledSubagentSession($event->jobId)),
        );
    }
}
