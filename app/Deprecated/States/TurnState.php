<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Agents\Commands\CloseTerminalTurn\CloseTerminalTurnCommand;
use App\Agents\Commands\DeliverClosingWords\DeliverClosingWordsCommand;
use App\Agents\Commands\OfferTurnWork\OfferTurnWorkCommand;
use App\Agents\Commands\OpenObservedTurn\OpenObservedTurnCommand;
use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Agents\Commands\RecordAgentStopped\RecordAgentStoppedCommand;
use App\Agents\Commands\RecordTurnStage\RecordTurnStageCommand;
use App\Agents\Dtos\AgentText;
use App\Agents\Events\AgentRestartApplied;
use App\Agents\Events\AgentRestartFailed;
use App\Agents\Events\AgentRestartRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\TerminalWorkRequested;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Messages\Events\MessageRead;
use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Enums\TurnStage;
use App\Deprecated\Sessions\Events\ProviderSessionRecoveryChosen;
use App\Deprecated\Sessions\Events\SessionTurnPromptAccepted;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\Sessions\Events\TerminalSessionRegistered;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Data\ClaimedTurn;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\RestartStart;
use App\Deprecated\States\StartPayloads\SessionStart;
use Generator;
use Illuminate\Support\Str;
use PhpOption\Option;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\RestartState;

/**
 * The session's turns: it keeps waiting work by origin until a prompt reached the driver, claims one turn at a time,
 * and puts back undelivered work at most twice, then holds it until the owner chooses how the session goes on. While
 * a restart is open it claims no turn, and it starts the restart's state when a turn runs.
 *
 * @deprecated
 */
#[StateType('core.sessions.turn', schemaVersion: 1)]
final class TurnState extends AgentState implements BaseState, SubjectState, UniqueState
{
    /**
     * How many times work is tried again after the turn that carried it failed.
     */
    public const int RETRY_LIMIT = 2;

    /**
     * @var array<string, string>
     */
    private array $pending = [];

    /**
     * The inbox each pending origin is answered in, for origins that name one.
     *
     * @var array<string, string>
     */
    private array $replyInboxes = [];

    private ClaimedTurn|null $claimed = null;

    /**
     * Whether the running turn's closing words were shared already, so a stop asked again within the turn shares none.
     */
    private bool $isClosingShared = false;

    /**
     * @var array<string, int>
     */
    private array $retries = [];

    /**
     * The work held back for the owner's decision, by origin, with its text.
     *
     * @var array<string, string>
     */
    private array $held = [];

    /**
     * Whether a restart of the session is open, so work waits until it is applied or failed.
     */
    private bool $isHeldForRestart = false;

    /**
     * Whether the session runs in its own terminal on a host machine: its turns start at prompts typed there, and
     * waiting work is offered at its stops instead of run by the journal.
     */
    private bool $isTerminalSession = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    public function hasWaitingTerminalWork(): bool
    {
        return $this->isTerminalSession
            && ! $this->isHeldForRestart
            && $this->claimed === null
            && $this->pending !== [];
    }

    // ----------[ Hooks ]----------

    /**
     * The driver started while a turn runs: the moment it is ready is kept on the turn, so the turn's start can be
     * measured stage by stage.
     *
     * @return Generator<int, RecordTurnStageCommand|StateReplyDecision>
     */
    public function onSessionStarted(SessionStarted $input): Generator
    {
        if ($this->claimed !== null) {
            yield new RecordTurnStageCommand($this->sessionId, $this->claimed->turnId(), TurnStage::DriverReady);
        }

        yield StateReplyDecision::delegate();
    }

    /**
     * The driver hands in a prompt while a journal turn runs: whether it is that turn's own is checked against its
     * digest. A prompt typed in a terminal session opens the turn it starts, unless an observed turn already runs.
     *
     * @return Generator<int, AcceptTurnPromptCommand|OpenObservedTurnCommand|StateReplyDecision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        if ($this->hasJournalTurnRunning()) {
            yield new AcceptTurnPromptCommand($this->sessionId, $this->claimed->turnId(), $input->prompt->text);
        } elseif ($this->isTerminalPromptOpeningTurn()) {
            yield $this->observedTurnOf($input->prompt->text, []);
        }

        yield StateReplyDecision::delegate();
    }

    /**
     * @return Generator<int, OpenObservedTurnCommand|OfferTurnWorkCommand|StateReplyDecision>
     */
    public function onTerminalWorkRequested(TerminalWorkRequested $input): Generator
    {
        if (! $this->hasWaitingTerminalWork()) {
            yield StateReplyDecision::delegate();

            return;
        }

        $offered = $this->pending;
        $work = $this->promptFor($offered);
        $turn = $this->observedTurnOf($work, $offered);
        $this->pending = [];

        yield $turn;
        yield $this->offerWorkFor($turn->request->id, $offered);
        yield StateReplyDecision::deny(AgentText::of('core.messages.terminal_wake', ['work' => $work]));
    }

    /**
     * The agent asks to stop, and every state above has let it: the words it closed the turn with are shared once a
     * turn, in the agent's own name, which a hook moment carries and a fact does not. A terminal session's turn takes
     * the work waiting for it by refusing the stop with its text, and closes when none waits.
     *
     * @return Generator<int, DeliverClosingWordsCommand|RecordTurnStageCommand|OfferTurnWorkCommand|CloseTerminalTurnCommand|StateReplyDecision>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        if ($this->hasUnsharedClosingWords($input->stop)) {
            yield $this->prepareClosingWords($input->stop->closingWords);
        }

        if ($this->hasSharedClaimedReply()) {
            yield new RecordTurnStageCommand($this->sessionId, $this->claimed->turnId(), TurnStage::ReplyDelivered);
        }

        if ($this->hasNoClaimedTerminalTurn()) {
            yield StateReplyDecision::delegate();

            return;
        }

        if (! $this->hasPendingActions()) {
            yield new CloseTerminalTurnCommand($this->sessionId, $this->claimed->turnId());
            yield StateReplyDecision::delegate();

            return;
        }

        $offered = $this->pending;

        yield $this->continueWith($this->claimed, $offered);
        yield $this->denyWhileWorkWaits($offered);
    }

    // ----------[ Events ]----------

    /**
     * New work waits: kept by its origin, once, and a turn is claimed for it when none runs.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    public function onTurnWorkArrived(TurnWorkArrived $event): Generator
    {
        if ($this->hasTurnWork($event->originKey)) {
            return;
        }

        $this->pending[$event->originKey] = $event->prompt;
        $this->rememberReplyInbox($event->originKey, $event->replyInboxId);
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        }
    }

    public function onMessageRead(MessageRead $event): void
    {
        $actor = ActorReference::forAgent($this->agentId);

        if ($this->hasTerminalRead($event->reader, $actor)) {
            $origin = AttentionOrigin::message($event->messageId);
            unset($this->pending[$origin->keyFor($actor)]);
        }
    }

    /**
     * The claimed turn's prompt reached the driver, so its work counts as delivered whatever the turn's end.
     */
    public function onSessionTurnPromptAccepted(SessionTurnPromptAccepted $event): void
    {
        if (! $this->hasClaimedTurn($event->turnId)) {
            return;
        }

        $this->claimed = $this->claimed->delivered();
    }

    /**
     * The claimed turn ended: its work is answered when its prompt reached the driver, and put back or parked when it
     * never did. A turn that exits leaving no work waiting is the agent's stop, recorded once so its parent is told.
     *
     * @return Generator<int, QueueTurnCommand|RecordAgentStoppedCommand>
     */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if (! $this->hasSettledClaimedTurn($event->turnId, $event->status)) {
            return;
        }

        if (! $this->isClaimedTurnDelivered()) {
            $this->returnWork($this->claimed, $event->status);
        }

        $stack = new StackTarget($this->agentId, $event->sessionId);
        $this->clearClaim();
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        } elseif ($this->shouldRecordAgentStopped($event->status)) {
            yield new RecordAgentStoppedCommand(stack: $stack, turnId: $event->turnId);
        }
    }

    /**
     * The session is asked to restart: new work waits, and a running turn is asked to stop by the restart's state.
     *
     * @return Generator<int, RestartState>
     */
    public function onAgentRestartRequested(AgentRestartRequested $event): Generator
    {
        if ($this->hasDifferentSession($event->sessionId)) {
            return;
        }

        $this->isHeldForRestart = true;

        if ($event->turnId !== null) {
            $target = new StackTarget($this->agentId, $this->sessionId);

            yield new RestartState(new RestartStart(
                $target,
                $event->restartId,
                $event->turnId,
                $event->killDueAt,
            ));
        }
    }

    /**
     * @return Generator<int, QueueTurnCommand>
     */
    public function onAgentRestartApplied(AgentRestartApplied $event): Generator
    {
        return $this->releaseFor($event->sessionId);
    }

    /**
     * @return Generator<int, QueueTurnCommand>
     */
    public function onAgentRestartFailed(AgentRestartFailed $event): Generator
    {
        return $this->releaseFor($event->sessionId);
    }

    /**
     * The owner chose how the session its provider refused goes on: the work held back is offered again, with its
     * tries counted afresh.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    public function onProviderSessionRecoveryChosen(ProviderSessionRecoveryChosen $event): Generator
    {
        foreach ($this->held as $originKey => $text) {
            $this->pending[$originKey] = $text;
            unset($this->retries[$originKey]);
        }

        $this->held = [];
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        }
    }

    public function onTerminalSessionRegistered(TerminalSessionRegistered $event): void
    {
        $this->isTerminalSession = true;
    }

    // ----------[ Internals ]----------

    private function rememberReplyInbox(string $originKey, string|null $inboxId = null): void
    {
        if ($inboxId !== null) {
            $this->replyInboxes[$originKey] = $inboxId;
        }
    }

    /**
     * The one inbox every pending origin is answered in; none when an origin names no inbox or they name several.
     */
    private function sharedReplyInbox(): string|null
    {
        $named = array_intersect_key($this->replyInboxes, $this->pending);
        $inboxes = array_unique($named);
        $isShared = count($named) === count($this->pending) && count($inboxes) === 1;

        if (! $isShared) {
            return null;
        }

        return reset($inboxes);
    }

    /**
     * The turn the terminal opens: its prompt is the agent's already, and it carries the work offered with it.
     *
     * @param  array<string, string>  $offered
     */
    private function observedTurnOf(string $prompt, array $offered): OpenObservedTurnCommand
    {
        $id = strtolower((string) Str::ulid());
        $request = new TurnRequest($id, $this->agentId, $this->sessionId, $prompt, []);
        $this->claimed = ClaimedTurn::observed($request, $offered);

        return new OpenObservedTurnCommand($request);
    }

    /**
     * The restart of this session ended: the work that waited is claimed.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    private function releaseFor(string $sessionId): Generator
    {
        if ($this->hasDifferentSession($sessionId)) {
            return;
        }

        $this->isHeldForRestart = false;
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        }
    }

    /**
     * Claims one turn for all the waiting work when none runs, and answers the command that queues it.
     */
    private function claim(): QueueTurnCommand|null
    {
        if ($this->hasNoClaimablePendingTurn()) {
            return null;
        }

        $id = strtolower((string) Str::ulid());
        $prompt = $this->promptFor($this->pending);
        $originKeys = array_keys($this->pending);
        $replyInbox = $this->sharedReplyInbox();
        $request = new TurnRequest($id, $this->agentId, $this->sessionId, $prompt, $originKeys, $replyInbox);
        $this->replyInboxes = [];
        $this->claimed = ClaimedTurn::queued($request, $this->pending);
        $this->pending = [];

        return new QueueTurnCommand($request);
    }

    /**
     * @param  array<string, string>  $work
     */
    private function promptFor(array $work): string
    {
        return implode("\n\n", array_unique($work));
    }

    /**
     * Work that never reached the driver goes back to wait, unless its turn ended with no way to know whether it
     * ran: then it is held, for an explicit new decision to offer again.
     */
    private function returnWork(ClaimedTurn $claimed, SessionTurnStatus $status): void
    {
        if ($status === SessionTurnStatus::OutcomeUnknown) {
            $this->hold($claimed);

            return;
        }

        $this->putBack($claimed);
    }

    private function hold(ClaimedTurn $claimed): void
    {
        foreach ($claimed->texts as $originKey => $text) {
            $this->held[$originKey] = $text;
        }
    }

    private function putBack(ClaimedTurn $claimed): void
    {
        foreach ($claimed->texts as $originKey => $text) {
            $tries = Option::fromArraysValue($this->retries, $originKey)->getOrElse(0);

            if ($tries >= self::RETRY_LIMIT) {
                $this->held[$originKey] = $text;

                continue;
            }

            $this->retries[$originKey] = $tries + 1;
            $this->pending[$originKey] = $text;
        }
    }

    /**
     * @param  array<string, string>  $offered
     */
    private function continueWith(ClaimedTurn $claimed, array $offered): OfferTurnWorkCommand
    {
        $this->claimed = $claimed->offering($offered);
        $this->pending = [];
        $this->isClosingShared = false;

        return $this->offerWorkFor($this->claimed->turnId(), $offered);
    }

    /**
     * @param  array<string, string>  $offered
     */
    private function offerWorkFor(string $turnId, array $offered): OfferTurnWorkCommand
    {
        $originKeys = array_keys($offered);

        return new OfferTurnWorkCommand($this->sessionId, $turnId, $originKeys);
    }

    private function clearClaim(): void
    {
        $this->claimed = null;
        $this->isClosingShared = false;
    }

    private function prepareClosingWords(string $words): DeliverClosingWordsCommand
    {
        $this->isClosingShared = true;

        $stack = new StackTarget($this->agentId, $this->sessionId);

        return new DeliverClosingWordsCommand($stack, $words);
    }

    /**
     * @param  array<string, string>  $offered
     */
    private function denyWhileWorkWaits(array $offered): StateReplyDecision
    {
        $work = $this->promptFor($offered);

        $message = AgentText::of('core.stop.work_waiting', ['work' => $work]);

        return StateReplyDecision::deny($message);
    }

    /**
     * @phpstan-assert-if-true !array{} $this->pending
     */
    private function hasPendingActions(): bool
    {
        return $this->pending !== [];
    }

    private function hasDifferentSession(string $sessionId): bool
    {
        return $sessionId !== $this->sessionId;
    }

    private function isTerminalSession(): bool
    {
        return (bool) ($this->isTerminalSession);
    }

    /**
     * Whether a turn the journal started runs, whose prompt the driver hands in; a terminal session runs none.
     *
     * @phpstan-assert-if-true ClaimedTurn $this->claimed
     */
    private function hasJournalTurnRunning(): bool
    {
        if ($this->isTerminalSession()) {
            return false;
        }

        return $this->claimed !== null;
    }

    /**
     * Whether a prompt typed in the terminal starts a turn: no observed turn runs yet.
     */
    private function isTerminalPromptOpeningTurn(): bool
    {
        if (! $this->isTerminalSession()) {
            return false;
        }

        return $this->claimed === null;
    }

    /**
     * Whether a turn is claimed and its closing words were shared.
     *
     * @phpstan-assert-if-true !=null $this->claimed
     */
    private function hasSharedClaimedReply(): bool
    {
        return $this->claimed !== null && $this->isClosingShared;
    }

    private function hasUnsharedClosingWords(StopDetail $stop): bool
    {
        return $stop->hasClosingWords() && ! $this->isClosingShared;
    }

    private function hasTurnWork(string $originKey): bool
    {
        $isClaimed = $this->claimed !== null && $this->claimed->carries($originKey);

        return isset($this->held[$originKey]) || $isClaimed;
    }

    private function hasTerminalRead(ActorReference $reader, ActorReference $actor): bool
    {
        return $this->isTerminalSession && $reader->isSameAs($actor);
    }

    /**
     * @phpstan-assert-if-true !=null $this->claimed
     */
    private function hasClaimedTurn(string $turnId): bool
    {
        return $this->claimed !== null && $this->claimed->isTurn($turnId);
    }

    /**
     * @phpstan-assert-if-true !=null $this->claimed
     */
    private function hasSettledClaimedTurn(string $turnId, SessionTurnStatus $status): bool
    {
        return $this->hasClaimedTurn($turnId) && ! $status->isLive();
    }

    private function shouldRecordAgentStopped(SessionTurnStatus $status): bool
    {
        return $status === SessionTurnStatus::Exited && ! $this->isHeldForRestart;
    }

    /**
     * @phpstan-assert-if-false !=null $this->claimed
     */
    private function hasNoClaimedTerminalTurn(): bool
    {
        return ! $this->isTerminalSession || $this->claimed === null;
    }

    private function isClaimedTurnDelivered(): bool
    {
        return (bool) ($this->claimed->isDelivered);
    }

    /**
     * @phpstan-assert-if-false =null $this->claimed
     * @phpstan-assert-if-false !=array{} $this->pending
     */
    private function hasNoClaimablePendingTurn(): bool
    {
        return $this->claimed !== null || $this->pending === [] || $this->isHeldForRestart || $this->isTerminalSession;
    }
}
