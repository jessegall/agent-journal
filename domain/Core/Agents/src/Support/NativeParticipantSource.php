<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\RunParticipantSource;
use App\Engine\Sessions\Dto\RunParticipant;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\ObserveNativeSubagent\ObserveNativeSubagentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Override;

/**
 * Says which agent a subagent of a driver is. It works for the inbox it shares with the agent that started it.
 */
final readonly class NativeParticipantSource implements RunParticipantSource
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function participantOf(DriverRun $giver, NativeSubagentData $seen): Option
    {
        // A subagent that uses a tool runs, also when its start was lost or it was taken to be done.
        $this->commands->dispatch(new ObserveNativeSubagentCommand($giver->id, new Some($seen)));

        return Agent::query()->withNativeKey($seen->key)->with('parent')->option()
            ->flatMap(fn (Agent $child): Option => Option::fromValue($child->parent)
                ->map(fn (Agent $parent): RunParticipant => $this->participant($child, $parent)));
    }

    /**
     * The subagent, with the inbox it shares with the agent that started it.
     */
    private function participant(Agent $child, Agent $parent): RunParticipant
    {
        $inboxId = $this->inboxes->sharedBy(
            $this->actors->actorOf($child->actor_id),
            $this->actors->actorOf($parent->actor_id),
        );

        return new RunParticipant($child->actor_id, $inboxId);
    }
}
