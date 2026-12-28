<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Chat\Broadcasts\ChildStateShown;
use Domain\Chat\Entries\StartedAgentStateReader;
use Domain\Chat\Events\StartedAgentAdded;
use Domain\Chat\Events\StartedAgentGone;
use Domain\Chat\Events\StartedAgentWorkChanged;
use Domain\Chat\Events\StartedAgentWorkEvent;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\StartedAgentRowSender;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\WorkProgresses;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;

/**
 * Refreshes the progress and badges in the chats that show a child agent: as it starts, works, waits, writes or is
 * gone.
 */
#[DisplayOnly]
final readonly class ShowStartedAgentWork
{
    public function __construct(
        private AgentsApi $agents,
        private Dispatcher $events,
        private ChatMemberCache $members,
        private StartedAgentStateReader $states,
        private StartedAgentRowSender $rows,
        private WorkProgresses $progress,
    ) {}

    /**
     * Signals the chats of the child agent and its ancestors when something they show of it changes.
     */
    public function handle(DriverRunShownEvent|AgentEvent|AgentStartEvent|AgentWaitChangeEvent $event): void
    {
        if ($event instanceof AgentDeleted) {
            // The agents it had started lose their parent, so the chats they came from show them no more.
            $children = $this->agents->findMany(AgentFilters::forActors($event->childActorIds));

            $subjects = [
                ...$event->originSubject,
                ...$this->subjectsAbove($event->parentActorId),
                ...self::originsOf($children->values()->all()),
            ];

            $this->signal($subjects, static fn (string $inboxId): StartedAgentGone => new StartedAgentGone($inboxId));

            return;
        }

        foreach ($this->childOf($event) as $child) {
            $parents = $this->agents->findMany(AgentFilters::above($child->actorId));

            $subjects = self::originsOf([$child, ...$parents->values()]);

            $this->signal($subjects, static fn (string $inboxId): StartedAgentWorkEvent => match (true) {
                $event instanceof AgentCreated => new StartedAgentAdded($inboxId),
                default => new StartedAgentWorkChanged($inboxId),
            });

            $progresses = $this->agents->findMany(AgentFilters::all()->only([$child->id]), $this->progress)->all();

            $this->showStateOf($child, $progresses, $subjects);

            foreach ($progresses as $progress) {
                $this->rows->send($child, $progress, array_values(array_unique($subjects)));
            }
        }
    }

    /**
     * The child agent the event is about: for a run the one that got its work in the run's chat; none for any other
     * agent.
     *
     * @param  DriverRunShownEvent|AgentEvent|AgentStartEvent|AgentWaitChangeEvent  $event
     * @return Option<AgentContract>
     */
    private function childOf(DriverRunShownEvent|AgentEvent|AgentStartEvent|AgentWaitChangeEvent $event): Option
    {
        if (! $event instanceof DriverRunShownEvent) {
            $agents = $this->agents->findMany(AgentFilters::forActors($event->actorId));

            return Option::fromValue($agents->first())->filter(
                static fn (AgentContract $agent): bool => $agent->originSubject->isDefined(),
            );
        }

        if ($event instanceof ChoosesItsGroups && ! $event->isInGroup(DriverRunShownEvent::class)) {
            return new None();
        }

        return InboxSubject::inboxIdOf($event->subject)->flatMap(fn (string $inboxId): Option => Option::fromValue(
            $this->agents->findMany(AgentFilters::givenWorkIn($inboxId))->firstWhere('actorId', $event->actorId),
        ));
    }

    /**
     * Where the agent of the actor and those above it were started; empty without an actor.
     *
     * @param  Option<string>  $actorId
     * @return list<string>
     */
    private function subjectsAbove(Option $actorId = new None()): array
    {
        $subjects = [];

        foreach ($actorId as $id) {
            $agents = $this->agents->findMany(AgentFilters::forActors($id));
            $parents = $this->agents->findMany(AgentFilters::above($id));

            $subjects = self::originsOf([...$agents->values(), ...$parents->values()]);
        }

        return $subjects;
    }

    /**
     * Where the agents were started.
     *
     * @param  list<AgentContract>  $agents
     * @return list<string>
     */
    private static function originsOf(array $agents): array
    {
        $subjects = [];

        foreach ($agents as $agent) {
            $subjects = [...$subjects, ...$agent->originSubject];
        }

        return $subjects;
    }

    /**
     * Signals each originating chat once, including those that show indirect descendants.
     *
     * @param  list<string>  $subjects
     * @param  callable(string): StartedAgentWorkEvent  $eventFor
     */
    private function signal(array $subjects, callable $eventFor): void
    {
        foreach (array_unique($subjects) as $subject) {
            foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
                $this->events->dispatch($eventFor($inboxId));
            }
        }
    }

    /**
     * Sends how the child agent does now to everyone who reads one of the chats, once.
     *
     * @param  AgentContract  $child
     * @param  array<string, WorkProgress>  $progresses
     * @param  list<string>  $subjects
     */
    private function showStateOf(AgentContract $child, array $progresses, array $subjects): void
    {
        $viewerIds = [];

        foreach (array_unique($subjects) as $subject) {
            foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
                array_push($viewerIds, ...$this->members->idsOf($inboxId));
            }
        }

        foreach ($this->states->statesFrom(new Collection([$child]), $progresses) as $state) {
            $this->events->dispatch(new ChildStateShown(array_values(array_unique($viewerIds)), $state));
        }
    }
}
