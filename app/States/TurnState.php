<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Agents\Commands\RecordAgentStopped\RecordAgentStoppedCommand;
use App\Agents\Commands\ShareClosingWords\ShareClosingWordsCommand;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\StopRequested;
use App\Sessions\Contracts\SessionFact;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\TurnWorkArrived;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Data\StackTarget;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;
use Illuminate\Support\Str;

/**
 * The session's turns, for its whole life: it keeps every piece of work waiting for the agent by its origin until a
 * turn's prompt reached the driver, claims one turn at a time, and when a turn ends without its prompt handed in puts
 * its work back to try again, at most twice for each origin, then parks it so it holds up nothing else.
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

    private TurnRequest|null $attempt = null;

    /**
     * The text of each origin the claimed turn carries, so a retry sends each one once.
     *
     * @var array<string, string>
     */
    private array $attemptTexts = [];

    private bool $isAttemptDelivered = false;

    /**
     * Whether the running turn's closing words were shared already, so a stop asked again within the turn shares none.
     */
    private bool $isClosingShared = false;

    /**
     * @var array<string, int>
     */
    private array $retries = [];

    /**
     * @var array<string, true>
     */
    private array $parked = [];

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

    // ----------[ Hooks ]----------

    /**
     * The driver hands in a prompt while a turn runs: whether it is that turn's own is checked against its digest.
     *
     * @return Generator<int, AcceptTurnPromptCommand|Decision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        if ($this->attempt !== null) {
            yield new AcceptTurnPromptCommand($this->sessionId, $this->attempt->id, $input->prompt->text);
        }

        yield Decision::delegate();
    }

    /**
     * The agent asks to stop, and every state above has let it: the words it closed the turn with are shared once a
     * turn, in the agent's own name, which a hook moment carries and a fact does not.
     *
     * @return Generator<int, ShareClosingWordsCommand|Decision>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        if ($input->stop->hasClosingWords() && ! $this->isClosingShared) {
            $this->isClosingShared = true;

            $stack = new StackTarget($this->agentId, $this->sessionId);

            yield new ShareClosingWordsCommand($stack, $input->stop->closingWords);
        }

        yield Decision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * New work waits: kept by its origin, once, and a turn is claimed for it when none runs.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    public function onTurnWorkArrived(TurnWorkArrived $event): Generator
    {
        $isClaimed = in_array($event->originKey, $this->attempt->originKeys ?? [], true);

        if (isset($this->parked[$event->originKey]) || $isClaimed) {
            return;
        }

        $this->pending[$event->originKey] = $event->prompt;
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        }
    }

    /**
     * The claimed turn's prompt reached the driver, so its work counts as delivered whatever the turn's end.
     */
    public function onSessionTurnPromptAccepted(SessionTurnPromptAccepted $event): void
    {
        if ($this->attempt === null || $event->turnId !== $this->attempt->id) {
            return;
        }

        $this->isAttemptDelivered = true;
    }

    /**
     * The claimed turn ended: its work is answered when its prompt reached the driver, and put back or parked when it
     * never did. A turn that exits leaving no work waiting is the agent's stop, recorded once so its parent is told.
     *
     * @return Generator<int, QueueTurnCommand|RecordAgentStoppedCommand>
     */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if ($this->attempt === null || $event->turnId !== $this->attempt->id || $event->status->isLive()) {
            return;
        }

        if (! $this->isAttemptDelivered) {
            $this->putBack();
        }

        $stack = new StackTarget($this->attempt->agentId, $event->sessionId);
        $this->attempt = null;
        $this->attemptTexts = [];
        $this->isAttemptDelivered = false;
        $this->isClosingShared = false;
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        } elseif ($event->status === SessionTurnStatus::Exited) {
            yield new RecordAgentStoppedCommand($stack, $event->turnId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Claims one turn for all the waiting work when none runs, and answers the command that queues it.
     */
    private function claim(): QueueTurnCommand|null
    {
        if ($this->attempt !== null || $this->pending === []) {
            return null;
        }

        $id = strtolower((string) Str::ulid());
        $prompt = implode("\n\n", array_values(array_unique($this->pending)));
        $originKeys = array_keys($this->pending);
        $this->attempt = new TurnRequest($id, $this->agentId, $this->sessionId, 1, null, $prompt, $originKeys);

        $this->attemptTexts = $this->pending;
        $this->pending = [];

        return new QueueTurnCommand($this->attempt);
    }

    private function putBack(): void
    {
        foreach ($this->attemptTexts as $originKey => $text) {
            $tries = $this->retries[$originKey] ?? 0;

            if ($tries >= self::RETRY_LIMIT) {
                $this->parked[$originKey] = true;

                continue;
            }

            $this->retries[$originKey] = $tries + 1;
            $this->pending[$originKey] = $text;
        }
    }
}
