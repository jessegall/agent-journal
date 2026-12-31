<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Chat\Broadcasts\ChildStateShown;
use Domain\Chat\Entries\StartedAgentStateReader;
use Domain\Chat\Events\StartedAgentAdded;
use Domain\Chat\Events\StartedAgentGone;
use Domain\Chat\Events\StartedAgentWorkChanged;
use Domain\Chat\Events\StartedAgentWorkEvent;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\KnownAgents;
use Domain\Chat\Support\StartedAgentRowSender;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Contracts\WorkProgresses;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Events\AgentCreated;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentLinked;
use Domain\Core\Agents\Events\AgentModelReported;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\NativeOccurrenceChanged;
use Domain\Core\Agents\Events\WorkMessageCreated;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\OriginSubjects;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;
use Override;

/**
 * Refreshes the progress and badges in the chats that show a child agent: as it starts, works, waits, writes or is
 * gone.
 */
#[DisplayOnly]
final readonly class ShowStartedAgentWork implements NewestDisplay
{
    public function __construct(
        private AgentsApi $agents,
        private KnownAgents $known,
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
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        if ($event instanceof AgentDeleted) {
            // The agents it had started lose their parent, so the chats they came from show them no more.
            $children = $this->agents->findMany(AgentFilters::forActors($event->childActorIds), new OriginSubjects());

            $subjects = [...$event->originSubject, ...$this->subjectsAbove($event->parentActorId), ...$children];

            $this->signal($subjects, static fn (string $inboxId): StartedAgentGone => new StartedAgentGone($inboxId));

            return;
        }

        foreach ($this->childOf($event) as $child) {
            $parents = $this->agents->findMany(AgentFilters::above($child->actorId), new OriginSubjects());

            $subjects = [...$child->originSubject, ...$parents];

            $isNew = $event instanceof AgentCreated
                || ($event instanceof NativeOccurrenceChanged && $event->isFirst);

            $this->signal($subjects, self::workSignalOf(?, $isNew));

            $progresses = $this->agents->findMany(AgentFilters::all()->only([$child->id]), $this->progress)->all();

            $this->showStateOf($child, $progresses, $subjects);

            foreach ($progresses as $progress) {
                $this->rows->send($child, $progress, array_values(array_unique($subjects)));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (self::isShownOnNoRow($event)) {
            return new None();
        }

        if ($event instanceof AgentCreated || $event instanceof AgentDeleted
            || ($event instanceof NativeOccurrenceChanged && $event->isFirst)) {
            return new Some($event::class.' '.$event->actorId);
        }

        if ($event instanceof DriverRunShownEvent) {
            if ($event instanceof ChoosesItsGroups && ! $event->isInGroup(DriverRunShownEvent::class)) {
                return new None();
            }

            return InboxSubject::inboxIdOf($event->subject)
                ->map(static fn (string $inboxId): string => "{$event->actorId} {$inboxId}");
        }

        if ($event instanceof AgentEvent
            || $event instanceof AgentStartEvent
            || $event instanceof AgentWaitChangeEvent) {
            return new Some($event->actorId);
        }

        return new None();
    }

    /**
     * Whether no row of started work shows what the event changed, as with the model of an agent started in no chat.
     */
    private static function isShownOnNoRow(object $event): bool
    {
        return self::isNativeWorkShownSeparately($event)
            || ($event instanceof AgentModelReported && ! $event->hasOrigin);
    }

    /**
     * Whether the native occurrence already shows the progress of the child.
     */
    private static function isNativeWorkShownSeparately(object $event): bool
    {
        return ($event instanceof AgentCreated && $event->isNative)
            || ($event instanceof AgentLinked && $event->type->is(AgentStartType::Native))
            || ($event instanceof WorkMessageCreated && $event->isNative);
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
            $agents = $this->agents->findMany(AgentFilters::forActors($event->actorId)->started());

            return Option::fromValue($agents->first())->filter(
                static fn (AgentContract $agent): bool => $agent->originSubject->isDefined(),
            );
        }

        return InboxSubject::inboxIdOf($event->subject)
            ->filter(fn (string $inboxId): bool => $this->agents->exists(
                AgentFilters::givenWorkIn($inboxId)->amongActors([$event->actorId]),
            ))
            ->flatMap(fn (): Option => Option::fromValue($this->known->among([$event->actorId])->first()));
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
            $agents = $this->agents->findMany(AgentFilters::forActors($id), new OriginSubjects());
            $parents = $this->agents->findMany(AgentFilters::above($id), new OriginSubjects());

            $subjects = [...$agents, ...$parents];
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

    /**
     * The signal to the chat of work that is new or changed.
     */
    private static function workSignalOf(string $inboxId, bool $isNew): StartedAgentWorkEvent
    {
        if ($isNew) {
            return new StartedAgentAdded($inboxId);
        }

        return new StartedAgentWorkChanged($inboxId);
    }
}
