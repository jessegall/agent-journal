<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Generator;
use Override;

/**
 * The state every agent starts with: it gives an agent back from another program what it missed, and pushes a small
 * state for each piece of its work.
 */
#[State(AgentActorType::class, 'agents.root', isRoot: true)]
final class AgentsRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly CurrentInbox $inbox,
        private readonly TakeoverTextWriter $takeover,
        private readonly ActorResolver $actors,
    ) {}

    // ----------[ Lifecycle ]----------

    /**
     * Pushes the states every agent keeps from its start.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(ShellLineState::class, [], $this->actorId);
        yield $this->states->build(MessagesState::class, [], $this->actorId);
        yield $this->states->build(PublishedTextState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Gives an agent back from another program what was written in the inbox while it was away.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        foreach ($this->inbox->id()->flatMap($this->missedIn(...)) as $text) {
            yield new ContextLine($text);
        }
    }

    // ----------[ Events ]----------

    /**
     * Pushes the held notices state with a notice held for the agent.
     *
     * @param  AgentNoticeHeld  $event
     * @return Generator<mixed, ActorState>
     */
    public function onAgentNoticeHeld(AgentNoticeHeld $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $values = [
                'heldNotices' => [$event->source => $event->text],
                'heldInboxIds' => self::bySource($event->source, $event->inboxId),
                'heldVersions' => self::bySource($event->source, $event->version),
            ];

            yield $this->states->build(HeldNoticesState::class, $values, $this->actorId);
        }
    }

    /**
     * Adds a notice to the agent's next hook call that its answer given with the reply command was dropped, as it had
     * already replied to that message.
     *
     * @param  TaggedReplyDropped  $event
     * @return Generator<mixed, ActorState>
     */
    public function onTaggedReplyDropped(TaggedReplyDropped $event): Generator
    {
        if ($event->writerId === $this->actorId) {
            $text = __('agents.states.root.reply_dropped', ['number' => $event->messageNumber]);

            $values = ['heldNotices' => ["reply-dropped:{$event->messageId}" => $text]];

            yield $this->states->build(HeldNoticesState::class, $values, $this->actorId);
        }
    }

    /**
     * Pushes a stop of the agent's turn when the user requested one.
     *
     * @param  DriverRunStopRequested  $event
     * @return Generator<mixed, ActorState>
     */
    public function onDriverRunStopRequested(DriverRunStopRequested $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield $this->states->build(StopTurnState::class, ['runId' => $event->runId], $this->actorId);
        }
    }

    /**
     * Puts a waiting state on the stack when the actor says it waits for one of its running commands.
     *
     * @param  AgentWaitStarted  $event
     * @return Generator<mixed, ActorState>
     */
    public function onAgentWaitStarted(AgentWaitStarted $event): Generator
    {
        $isAnotherActor = $event->actorId !== $this->actorId;

        if ($isAnotherActor) {
            return;
        }

        yield $this->states->build(WaitingState::class, [
            'segmentId' => $event->segmentId,
            'command' => $event->command,
            'title' => $event->title,
            'inboxId' => $event->inboxId,
        ], $this->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * The value under the source of its notice; an empty list when there is none.
     *
     * @template TValue
     *
     * @param  string  $source
     * @param  Option<TValue>  $value
     * @return array<string, TValue>
     */
    private static function bySource(string $source, Option $value = new None()): array
    {
        return $value->map(static fn (mixed $held): array => [$source => $held])->getOrElse([]);
    }

    /**
     * What was written in the inbox while the actor worked with another program; none when it did not.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function missedIn(string $inboxId): Option
    {
        $actor = $this->actors->actorOf($this->actorId);

        return $this->takeover->textFor($actor, $inboxId);
    }
}
