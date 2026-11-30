<?php

declare(strict_types=1);

namespace App\Sessions\States\Support;

use App\Events\Sessions\SessionOpened;
use App\Models\Agents\AgentStackRow;
use App\Stacks\AgentState;
use App\Stacks\Exceptions\StateSchemaUnknown;
use App\Stacks\Exceptions\StateTransferUnknown;
use App\Stacks\StartPayloads\SessionStart;
use App\Stacks\StateLoading\StateValues;
use App\Stacks\States;
use App\Stacks\StateTypes;
use App\Support\StackTransaction;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Time\Contracts\ServerClock;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The life of a session's states: its stack opens on its base states, the ready state at the bottom, and closes when
 * the session ends. Only a session's start does this, so it reads the stack through the explicit authorized query,
 * not the caller's own.
 */
final readonly class SessionStateLifecycle
{
    /**
     * @param  list<class-string<AgentState>>  $baseStates  bottom first, as config/journal.php lists them
     */
    public function __construct(
        private StackTransaction $transaction,
        private ServerClock $clock,
        private StateTypes $types,
        private States $states,
        private array $baseStates,
    ) {}

    /**
     * Opens the stack for the session named by a start.
     */
    public function openFor(SessionOpened $event): void
    {
        $target = new StackTarget($event->agentId, $event->sessionId);

        $this->open($target, $event->conversationId);
    }

    /**
     * Opens the stack on its base states, the ready state at the bottom, or leaves the one a racing start opened
     * first. A resumed conversation carries the durable frames of its last closed stack above that base, in
     * order; only the open whose insert won enters them.
     */
    public function open(StackTarget $target, string|null $conversationId = null): void
    {
        $this->transaction->assertOpen($target);

        $base = array_map(
            fn (string $baseState, int $place) => $this->baseFrameOf(
                $this->states->makeAs($baseState, new SessionStart($target)),
                $place === 0,
            ),
            $this->baseStates,
            array_keys($this->baseStates),
        );

        $frames = new FrameRecords([...$base, ...$this->carriedFrames($target, $conversationId)]);

        AgentStackRow::create($target, $frames, $this->types->ticking());

        AgentStackRow::findLockedAuthorizedFor($target)->frames->checkBottom();
    }

    /**
     * The durable frames a resumed start carries from the chosen conversation's last closed stack; a frame whose type is no longer
     * registered or whose stored schema is unknown refuses the start, so no stack opens without its owed work.
     *
     * @return list<FrameRecord>
     *
     * @throws StateTransferUnknown
     * @throws StateSchemaUnknown
     */
    private function carriedFrames(StackTarget $target, string|null $conversationId): array
    {
        if ($conversationId === null) {
            return [];
        }

        $previous = AgentStackRow::findLastClosedBefore($target, $conversationId)
            ->map(fn (AgentStackRow $row) => $row->frames->all());
        $carriedFrames = [];

        foreach ($previous->getOrElse([]) as $record) {
            if ($record->isBottom) {
                continue;
            }

            if (! $this->types->registry()->has($record->typeKey)) {
                throw StateTransferUnknown::for($record->description());
            }

            $type = $this->types->registry()->get($record->typeKey);

            if ($record->schemaVersion !== $type->schemaVersion) {
                throw StateSchemaUnknown::for($record->description(), $type->schemaVersion);
            }

            if ($type->isDurable()) {
                $carriedFrames[] = $record;
            }
        }

        return $carriedFrames;
    }

    public function close(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $agentStack = AgentStackRow::findLockedAuthorizedFor($target);
        $agentStack->closeAt(CarbonImmutable::now());
    }

    /**
     * The frame of a base state, made fresh for each session, the first one the stack's bottom: a base state is never
     * carried over.
     */
    private function baseFrameOf(AgentState $state, bool $isBottom): FrameRecord
    {
        $type = $this->types->registry()->typeOf($state);

        return new FrameRecord(
            (string) Str::ulid(),
            $type->key,
            $state->subject(),
            $isBottom,
            $type->schemaVersion,
            $this->clock->now(),
            StateValues::of($state),
        );
    }
}
