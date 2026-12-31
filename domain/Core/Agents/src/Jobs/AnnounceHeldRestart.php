<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use Domain\Core\Agents\Events\RestartStillHeld;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\AgentStart;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Looks, some time after a start had to wait for processes, whether it still does, and raises that for the agent above.
 */
final class AnnounceHeldRestart implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * How long a start waits before the agent above is told, in seconds.
     */
    public const int SECONDS_AFTER = 600;

    public function __construct(public readonly string $actorId, public readonly string $inboxId) {}

    /**
     * Raises the event while the start waits and a process it waits for runs; nothing for an agent nobody started.
     */
    public function handle(ProcessReader $processes, Dispatcher $events): void
    {
        $failure = AgentStart::query()->forActorId($this->actorId)->inInbox($this->inboxId)->option()
            ->flatMap(static fn (AgentStart $start): Option => $start->failure);

        $runningIds = array_column($processes->runningInBackgroundOf($this->actorId), 'id');
        $waitedFor = [];

        foreach ($failure as $why) {
            $waitedFor = array_values(array_filter(
                $why->holding,
                static fn (HoldingProcessData $process): bool => in_array($process->processId, $runningIds, true),
            ));
        }

        if ($waitedFor === []) {
            return;
        }

        $works = AgentAssignment::query()->forUndismissedChildren()->forChildActor($this->actorId);

        foreach ($works->with('child')->option() as $work) {
            $events->dispatch(new RestartStillHeld($work->parent_actor_id, $this->actorId, $work->child->name, $waitedFor));
        }
    }
}
