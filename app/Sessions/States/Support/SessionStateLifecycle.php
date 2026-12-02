<?php

declare(strict_types=1);

namespace App\Sessions\States\Support;

use App\Events\Sessions\SessionOpened;
use App\Models\Agents\AgentStackRow;
use App\States\AgentState;
use App\States\RootState;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\States\StateLoading\StateValues;
use App\States\StateTypes;
use App\Support\StackTransaction;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Time\Contracts\ServerClock;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The life of a session's states: its stack opens on its base states, the profile state at the bottom, and closes when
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
        private StateBuilder $states,
        private array $baseStates,
    ) {}

    /**
     * Opens the stack for the session named by a start.
     */
    public function openFor(SessionOpened $event): void
    {
        $this->open($event->stackTarget());
    }

    /**
     * Opens the stack on its base states, the profile state at the bottom, or leaves the one a racing start opened
     * first.
     */
    public function open(StackTarget $target): void
    {
        $this->transaction->assertOpen($target);

        $start = new SessionStart($target);

        $base = array_map(
            fn (string $baseState, int $place) => $this->baseFrameOf(
                $this->states->makeAs($baseState, $start),
                $place === 0,
            ),
            $this->baseStates,
            array_keys($this->baseStates),
        );

        $frames = new FrameRecords($base);

        AgentStackRow::create($target, $frames, $this->types->ticking());

        AgentStackRow::findLockedAuthorizedFor($target)->frames->checkBottom();
    }

    /**
     * The stored frames of a stack, with a fresh root put under a stack that was opened before the root was its bottom;
     * a stack that has its root already is given back as it is.
     */
    public function rooted(FrameRecords $records, StackTarget $target): FrameRecords
    {
        if ($records->hasBottomOf(StateTypes::keyOf(RootState::class))) {
            return $records;
        }

        return $records->withRootBelow($this->baseFrameOf($this->states->makeAs(RootState::class, new SessionStart($target)), true));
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
