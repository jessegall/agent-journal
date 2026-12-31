<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\TellOfGivenUpAgent\TellOfGivenUpAgentCommand;
use Domain\Core\Agents\Contracts\AgentWorkSource;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\OpenWork;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Support\AgentWorkReader;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

/**
 * Offers the work of an agent that did not come back to its domains, and reports what nobody took over.
 */
#[Tries(1)]
final class GiveUpDroppedAgent implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $actorId, public readonly int $tries) {}

    /**
     * Asks each domain about its own work; nothing is sent when all of it was taken over.
     */
    public function handle(
        AgentWorkReader $work,
        CurrentActor $current,
        CommandBus $commands,
        OwnerInboxReader $ownerInboxes,
        ActorResolver $actors,
    ): void
    {
        $left = $work->notTakenOver(
            $this->actorId,
            $this->takeOver($current, ?, ?),
        );

        if ($left === []) {
            return;
        }

        $records = array_map(static fn (OpenWork $piece): RecordReference => $piece->record, $left);

        $commands->dispatch(new TellOfGivenUpAgentCommand($this->actorId, $records));

        $reason = __('agents.starts.failure.dropped_out', ['tries' => $this->tries]);
        $observation = StartObservation::failed(StartFailureData::droppedOut($reason), []);

        foreach ($ownerInboxes->inboxAwaiting($actors->actorOf($this->actorId)) as $inboxId) {
            $commands->dispatch(new RecordAgentStartCommand($this->actorId, $inboxId, $observation));
        }
    }

    /**
     * Whether the domain of the work gave it to somebody else, asked in the name of who it is done for.
     */
    private function takeOver(CurrentActor $current, AgentWorkSource $source, OpenWork $work): bool
    {
        $take = static fn (): bool => $source->takeOver($work);

        return $work->ownerActorId
            ->map($current->actingAs(?, $take))
            ->getOrCall($take);
    }
}
