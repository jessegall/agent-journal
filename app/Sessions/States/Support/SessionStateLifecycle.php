<?php

declare(strict_types=1);

namespace App\Sessions\States\Support;

use App\Agents\Models\AgentStackRow;
use App\Domains\Contracts\DomainAvailability;
use App\Domains\DomainRegistry;
use App\Sessions\Events\SessionOpened;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\Frames\Frame;
use App\States\Mutations\StatePush;
use App\States\RootState;
use App\States\StackTransaction;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\States\StateLoading\StateValues;
use App\States\StateTypes;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use App\Support\Time\Contracts\ServerClock;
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
        private StatePush $push,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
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

        $states = array_map(fn (string $class) => $this->states->makeAs($class, $start), $this->baseStateClasses());
        $frames = array_map(
            fn (AgentState $state, int $place) => $this->baseFrameOf($state, $place === 0),
            $states,
            array_keys($states),
        );

        $created = AgentStackRow::create($target, new FrameRecords($frames), $this->types->ticking());
        $row = AgentStackRow::findLockedAuthorizedFor($target);
        $row->frames->checkBottom();

        if ($created) {
            foreach ($states as $state) {
                foreach ($state->initialChildren() as $child) {
                    $this->push->push($target, $row, $child);
                }
            }
        }
    }

    /**
     * The stored frames of a stack, with a fresh root put under a stack that was opened before the root was its bottom;
     * a stack that has its root already is given back as it is.
     */
    public function rooted(FrameRecords $records, StackTarget $target): FrameRecords
    {
        $start = new SessionStart($target);

        $rooted = $this->rootedRecords($records, $start);

        $missing = array_filter(
            array_slice($this->baseStateClasses(), 1),
            fn (string $baseState) => ! $rooted->holdAnyOf([StateTypes::keyOf($baseState)]),
        );

        if ($missing === []) {
            return $rooted;
        }

        $frames = array_map(fn (string $baseState) => $this->baseFrameOfClass($baseState, $start, false), $missing);

        return $rooted->withAboveBottom(array_values($frames));
    }

    /**
     * The root first, then the base states the enabled domains contribute, then the rest of the configured ones.
     *
     * @return list<class-string<AgentState>>
     */
    private function baseStateClasses(): array
    {
        return [
            $this->baseStates[0],
            ...$this->contributedBaseStates(),
            ...array_slice($this->baseStates, 1),
        ];
    }

    /**
     * @return list<class-string<AgentState>>
     */
    private function contributedBaseStates(): array
    {
        $contributed = [];

        foreach ($this->domains->all() as $domain) {
            if ($this->availability->isEnabled($domain->name)) {
                $contributed = [
                    ...$contributed,
                    ...$domain->baseStates(),
                ];
            }
        }

        return $contributed;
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
    /**
     * @param  class-string<AgentState>  $state
     */
    private function baseFrameOfClass(string $state, SessionStart $start, bool $isBottom): FrameRecord
    {
        return $this->baseFrameOf($this->states->makeAs($state, $start), $isBottom);
    }

    private function baseFrameOf(AgentState $state, bool $isBottom): FrameRecord
    {
        $type = $this->types->registry()->typeOf($state);
        $subject = Frame::subjectOf($state);
        $values = StateValues::of($state);

        return new FrameRecord(
            (string) Str::ulid(),
            $type->key,
            $subject,
            $isBottom,
            $type->schemaVersion,
            $this->clock->now(),
            $values,
        );
    }

    private function rootedRecords(FrameRecords $records, SessionStart $start): FrameRecords
    {
        if ($records->hasBottomOf(StateTypes::keyOf(RootState::class))) {
            return $records;
        }

        return $records->withRootBelow($this->baseFrameOf($this->states->makeAs(RootState::class, $start), true));
    }
}
