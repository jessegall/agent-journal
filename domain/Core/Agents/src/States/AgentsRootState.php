<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\AgentRunnerResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Publishing\PublishedTextReader;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextAccess;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ContextSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateBuilder;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Core\Agents\Turns\CurrentInbox;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageRead;
use Generator;
use Override;
use PhpOption\Option;

/**
 * The state every actor starts with for its turns: it ends the actor's turn at its next tool call once requested to.
 */
#[State(AgentRecipient::class, 'agents.root', isRoot: true)]
final class AgentsRootState extends ActorState implements ContextSource
{
    /**
     * Whether someone requested the actor's turn to stop since the turn began.
     */
    public bool $isStopRequested = false;

    /**
     * The work that waits for an agent in a place of its own, by what it is about, sent at the next hook.
     *
     * @var array<string, string>
     */
    public array $heldNotices = [];

    /**
     * The inbox of each held notice that is about a message, by what it is about, so the agent reads the message once
     * its notice is sent.
     *
     * @var array<string, string>
     */
    public array $heldInboxIds = [];

    /**
     * Whether the line for the work held now went out, so it goes out once.
     */
    public bool $isHeldWorkAnnounced = false;

    /**
     * The digest of the journal's text last sent to an agent that runs in a place of its own.
     */
    public string $sentTextDigest = '';

    public function __construct(
        private readonly StateBuilder $states,
        private readonly CurrentInbox $inbox,
        private readonly TakeoverTextWriter $takeover,
        private readonly ActorResolver $actors,
        private readonly AgentRunnerResolver $runners,
        private readonly PublishedTextReader $publishedText,
    ) {}

    /**
     * Who may read the notices the state holds for the agent: the members of each chat they came from, and the agent
     * alone once one of them came from no chat.
     */
    #[Override]
    public function contextAccess(): ContextAccess
    {
        $noticesOutsideChats = array_diff_key($this->heldNotices, $this->heldInboxIds);
        $isPrivate = $noticesOutsideChats !== [];
        $inboxIds = array_values(array_unique($this->heldInboxIds));
        $subjects = array_map(InboxSubject::of(...), $inboxIds);

        return new ContextAccess($subjects, $isPrivate);
    }

    // ----------[ Lifecycle ]----------

    /**
     * Puts the state that follows the agent's shell lines on the stack, beside this root, for as long as it lives.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(ShellLineState::class, [], $this->actorId);
        yield $this->states->build(MessagesState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Starts each turn with no stop requested, gives an agent that runs in a place of its own the journal's text, and
     * gives an agent back from another program what it missed in the chat.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $this->isStopRequested = false;

        yield from $this->publishedTextLines();
        yield from $this->heldNoticeLines();

        foreach ($this->inbox->id()->flatMap($this->missedIn(...)) as $text) {
            yield new ContextLine($text);
        }
    }

    /**
     * Sends the actor the work held for it, and ends the turn as the program requests to use a tool, once a stop
     * was requested.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|StateResponse|ReadMessageCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->newerTextLines();
        yield from $this->heldNoticeLines();
        yield from $this->stopReplies();
    }

    /**
     * Sends the actor the work held for it with the prompt that starts its turn, such as the line that woke it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->heldNoticeLines();
    }

    /**
     * Ends the turn as a tool finishes, once a stop was requested.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->stopReplies();
    }

    /**
     * One line that starts a turn of the program in a terminal while work is held for it, once for the work held now.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::WakeRequested)]
    public function onWakeRequested(HookCall $call): Generator
    {
        $isWakeDue = $this->heldNotices !== [] && ! $this->isHeldWorkAnnounced;

        if (! $isWakeDue) {
            return;
        }

        $this->isHeldWorkAnnounced = true;

        yield new ContextLine(__('agents.states.root.wake'));
    }

    // ----------[ Events ]----------

    /**
     * Keeps work that waits for the actor, once for what it is about.
     *
     * @param  AgentNoticeHeld  $event
     * @return iterable<never>
     */
    public function onAgentNoticeHeld(AgentNoticeHeld $event): iterable
    {
        $isForActor = $event->actorId === $this->actorId;

        if ($isForActor) {
            $this->heldNotices[$event->source] = $event->text;

            foreach ($event->inboxId as $inboxId) {
                $this->heldInboxIds[$event->source] = $inboxId;
            }

            $this->isHeldWorkAnnounced = false;
        }

        return [];
    }

    /**
     * Lets go of the held notice of a message the actor has read, such as a prompt it typed that became a message.
     *
     * @param  MessageRead  $event
     * @return iterable<never>
     */
    public function onMessageRead(MessageRead $event): iterable
    {
        $isActorsRead = $event->readerId === $this->actorId;

        if ($isActorsRead) {
            unset($this->heldNotices["message:{$event->messageId}"], $this->heldInboxIds["message:{$event->messageId}"]);
        }

        return [];
    }

    /**
     * Keeps that someone requested the actor's turn to stop.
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
     * @return Generator<mixed, WaitingState>
     */
    public function onAgentWaitStarted(AgentWaitStarted $event): Generator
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

    /**
     * Lets go of the held notice of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return iterable<never>
     */
    public function onMessageDeleted(MessageDeleted $event): iterable
    {
        unset($this->heldNotices["message:{$event->messageId}"], $this->heldInboxIds["message:{$event->messageId}"]);

        return [];
    }

    /**
     * Lets go of the held notices of an inbox that was deleted.
     *
     * @param  InboxDeleted  $event
     * @return iterable<never>
     */
    public function onInboxDeleted(InboxDeleted $event): iterable
    {
        $this->forgetHeldOf($event->inboxId);

        return [];
    }

    /**
     * Lets go of the held notices of an inbox the actor left.
     *
     * @param  InboxMemberRemoved  $event
     * @return iterable<never>
     */
    public function onInboxMemberRemoved(InboxMemberRemoved $event): iterable
    {
        if ($event->memberId === $this->actorId) {
            $this->forgetHeldOf($event->inboxId);
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Lets go of every held notice about the inbox.
     */
    private function forgetHeldOf(string $inboxId): void
    {
        foreach (array_keys($this->heldInboxIds, $inboxId, true) as $source) {
            unset($this->heldNotices[$source], $this->heldInboxIds[$source]);
        }
    }

    /**
     * The work held for the actor as context lines, sent once, and the agent as the reader of each message among it.
     *
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    private function heldNoticeLines(): Generator
    {
        $notices = $this->heldNotices;
        $inboxIds = $this->heldInboxIds;

        $this->heldNotices = [];
        $this->heldInboxIds = [];
        $this->isHeldWorkAnnounced = false;

        foreach ($notices as $source => $text) {
            yield new ContextLine($text);

            if (isset($inboxIds[$source])) {
                yield new ReadMessageCommand($inboxIds[$source], substr($source, strlen('message:')));
            }
        }
    }

    /**
     * The journal's text of the version in use, for an agent that runs in a place of its own; none for one in a
     * container, which reads it from its files.
     *
     * @return list<ContextLine>
     */
    private function publishedTextLines(): array
    {
        $isElsewhere = $this->runners->claimingRunnerOf($this->actorId)->isDefined();

        if (! $isElsewhere) {
            return [];
        }

        $text = $this->publishedText->textOf($this->actorId);

        $this->sentTextDigest = $text->map(self::digestOf(...))->getOrElse('');

        return $text->map(self::contextLinesOf(...))->getOrElse([]);
    }

    /**
     * The journal's text of a newer version published to an agent that runs in a place of its own, sent once; none for
     * an agent in a container or one whose version did not change.
     *
     * @return list<ContextLine>
     */
    private function newerTextLines(): array
    {
        $isElsewhere = $this->runners->claimingRunnerOf($this->actorId)->isDefined();

        if (! $isElsewhere) {
            return [];
        }

        $pinned = $this->publishedText->pinnedTextOf($this->actorId);
        $newer = $pinned->filter(fn (string $text): bool => self::digestOf($text) !== $this->sentTextDigest);

        foreach ($newer as $text) {
            $this->sentTextDigest = self::digestOf($text);

            return self::contextLinesOf($text);
        }

        return [];
    }

    /**
     * The digest of a text.
     */
    private static function digestOf(string $text): string
    {
        return hash('sha256', $text);
    }

    /**
     * The text as the one context line of a list.
     *
     * @param  string  $text
     * @return list<ContextLine>
     */
    private static function contextLinesOf(string $text): array
    {
        return [
            new ContextLine($text),
        ];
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

    /**
     * The answer that ends the turn, once, when a stop was requested; none otherwise.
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
