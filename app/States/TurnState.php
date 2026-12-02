<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Commands\QueueTurn\QueueTurnCommand;
use App\Contracts\Events\Event;
use App\Events\Sessions\SessionTurnRecorded;
use App\Events\Sessions\TurnWorkArrived;
use App\Sessions\Contracts\SessionFact;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\UniqueState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;
use Illuminate\Support\Str;

/**
 * The session's turns, for its whole life: it keeps every piece of work waiting for the agent by its origin until a
 * turn has answered it, claims one turn at a time, and when a turn fails puts its work back to try again, at most
 * twice for each origin, then parks it so it holds up nothing else.
 */
#[StateType('core.sessions.turn', schemaVersion: 1)]
final class TurnState extends AgentState implements BaseState, UniqueState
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

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionFact || $event->sessionId === $this->sessionId;
    }

    // ----------[ Events ]----------

    /**
     * New work waits: kept by its origin, once, and a turn is claimed for it when none runs.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    public function onTurnWorkArrived(TurnWorkArrived $event): Generator
    {
        if (isset($this->parked[$event->originKey]) || in_array($event->originKey, $this->attempt->originKeys ?? [], true)) {
            return;
        }

        $this->pending[$event->originKey] = $event->prompt;
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
        }
    }

    /**
     * The claimed turn ended: its work is answered when it exited, and put back or parked when it failed.
     *
     * @return Generator<int, QueueTurnCommand>
     */
    public function onSessionTurnRecorded(SessionTurnRecorded $event): Generator
    {
        if ($this->attempt === null || $event->turnId !== $this->attempt->id || $event->status->isLive()) {
            return;
        }

        if ($event->status === SessionTurnStatus::Failed) {
            $this->putBack($this->attempt);
        }

        $this->attempt = null;
        $queued = $this->claim();

        if ($queued !== null) {
            yield $queued;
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

        $this->attempt = new TurnRequest(
            strtolower((string) Str::ulid()),
            $this->agentId,
            $this->sessionId,
            1,
            null,
            implode("\n\n", array_values(array_unique($this->pending))),
            array_keys($this->pending),
        );

        $this->pending = [];

        return new QueueTurnCommand($this->attempt);
    }

    private function putBack(TurnRequest $failed): void
    {
        foreach ($failed->originKeys as $originKey) {
            $tries = $this->retries[$originKey] ?? 0;

            if ($tries >= self::RETRY_LIMIT) {
                $this->parked[$originKey] = true;

                continue;
            }

            $this->retries[$originKey] = $tries + 1;
            $this->pending[$originKey] = $failed->prompt;
        }
    }
}
