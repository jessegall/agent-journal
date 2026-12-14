<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateBuilder;
use App\Engine\States\StateResponse;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\CurrentInbox;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Override;
use PhpOption\Option;

/**
 * The state every actor starts with for its turns: it ends the actor's turn at its next tool call once asked to.
 */
#[State(Actor::class, 'agents.root', isRoot: true)]
final class AgentsRootState extends ActorState
{
    /**
     * Whether someone asked the actor's turn to stop since the turn began.
     */
    public bool $isStopRequested = false;

    public function __construct(
        private readonly StateBuilder $states,
        private readonly CurrentInbox $inbox,
        private readonly TakeoverTextWriter $takeover,
        private readonly ActorResolver $actors,
    ) {}

    // ----------[ Lifecycle ]----------

    /**
     * Puts the state that follows the agent's shell lines on the stack, beside this root, for as long as it lives.
     *
     * @return iterable<ActorState>
     */
    #[Override]
    public function onEnter(): iterable
    {
        yield $this->states->build(ShellLineState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Starts each turn with no stop asked for, and gives an agent back from another program what it missed in the chat.
     *
     * @param  HookCall  $call
     * @return iterable<ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        $this->isStopRequested = false;

        foreach ($this->inbox->id()->flatMap($this->missedIn(...)) as $text) {
            yield new ContextLine($text);
        }
    }

    /**
     * Ends the turn as the program asks to use a tool, once a stop was asked for.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->stopReplies();
    }

    /**
     * Ends the turn as a tool finishes, once a stop was asked for.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->stopReplies();
    }

    // ----------[ Events ]----------

    /**
     * Keeps that someone asked the actor's turn to stop.
     *
     * @param  DriverRunStopRequested  $event
     * @return iterable<never>
     */
    public function onDriverRunStopRequested(DriverRunStopRequested $event): iterable
    {
        $isSameRun = $event->actorId === $this->actorId;

        if ($isSameRun) {
            $this->isStopRequested = true;
        }

        return [];
    }

    /**
     * Puts a waiting state on the stack when the actor says it waits for one of its running commands.
     *
     * @param  AgentWaitStarted  $event
     * @return iterable<WaitingState>
     */
    public function onAgentWaitStarted(AgentWaitStarted $event): iterable
    {
        $isAnotherActor = $event->actorId !== $this->actorId;

        if ($isAnotherActor) {
            return;
        }

        $waiting = new WaitingState();

        $waiting->segmentId = $event->segmentId;
        $waiting->command = $event->command;
        $waiting->title = $event->title;
        $waiting->inboxId = $event->inboxId->getOrElse(null);

        yield $waiting;
    }

    // ----------[ Internals ]----------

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

    /**
     * The answer that ends the turn, once, when a stop was asked for; none otherwise.
     *
     * @return list<StateResponse>
     */
    private function stopReplies(): array
    {
        if (! $this->isStopRequested) {
            return [];
        }

        $this->isStopRequested = false;

        return [
            StateResponse::stop(__('agents.states.root.stopped')),
        ];
    }
}
