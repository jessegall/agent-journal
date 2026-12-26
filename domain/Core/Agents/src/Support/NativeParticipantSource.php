<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\RunParticipantSource;
use App\Engine\Sessions\Dto\RunParticipant;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\ObserveNativeAgent\ObserveNativeAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Says which agent a child agent of a driver is. It works for the inbox it shares with the agent that started it.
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
        // A child agent that uses a tool runs, also when its start was lost or it was taken to be done.
        $this->commands->dispatch(new ObserveNativeAgentCommand($giver->id, new Some($seen)));

        foreach (Agent::query()->withNativeKey($seen->key)->with('parent')->option() as $child) {
            return Option::fromValue($child->parent)->map($this->participant($child, ?));
        }

        return new None();
    }

    /**
     * The child agent, with the inbox it shares with the agent that started it.
     */
    private function participant(Agent $child, Agent $parent): RunParticipant
    {
        $actor = $this->actors->actorOf($child->actor_id);
        $starter = $this->actors->actorOf($parent->actor_id);
        $shared = InboxFilters::onlyBetween($actor, $starter)->matching(ArchiveFilter::Active)->limit(1);

        $inboxId = Option::fromArraysValue($this->inboxes->findMany($shared, new Ids()), 0)
            ->getOrCall(fn (): string => $this->inboxes->openDirect($actor, $starter)->id);

        return new RunParticipant($child->actor_id, $inboxId);
    }
}
