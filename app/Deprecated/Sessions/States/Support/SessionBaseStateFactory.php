<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\States\Support;

use App\Deprecated\Domains\Contracts\DomainAvailability;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Sessions\Exceptions\InvalidBaseState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\RootState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use App\Deprecated\States\StateTypeCatalogue;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Storage\FrameRecord;
use App\Deprecated\Support\Storage\FrameRecordList;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Illuminate\Support\Str;

/**
 * Constructs and upgrades base frames without starting or changing a session.
 *
 * @deprecated
 */
final readonly class SessionBaseStateFactory
{
    /**
     * @param  list<class-string<AgentState>>  $baseStates
     */
    public function __construct(
        private ServerClock $clock,
        private StateTypeCatalogue $types,
        private StateBuilder $states,
        private DomainRegistry $domains,
        private DomainAvailability $availability,
        private array $baseStates,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * @return list<AgentState>
     */
    public function statesFor(StackTarget $target): array
    {
        $start = new SessionStart($target);

        return array_map(fn (string $class) => $this->states->makeAs($class, $start), $this->baseStateClasses());
    }

    /**
     * @param  list<AgentState>  $states
     */
    public function framesFor(array $states): FrameRecordList
    {
        $locations = array_keys($states);

        $frames = array_map(
            fn (AgentState $state, int $location) => $this->baseFrameOf($state, $location === 0),
            $states,
            $locations,
        );

        return new FrameRecordList($frames);
    }

    /**
     * Adds the root and any enabled base frames missing from the stored stack.
     */
    public function rooted(FrameRecordList $records, StackTarget $target): FrameRecordList
    {
        $start = new SessionStart($target);

        $rooted = $this->rootedRecords($records, $start);

        $stored = $rooted->all();
        $ordered = $this->orderedFrames($stored, $start);

        if ($this->hasSameOrder($ordered, $stored)) {
            return $rooted;
        }

        return new FrameRecordList($ordered);
    }

    /**
     * The root first, then the base states the enabled domains contribute, then the rest of the configured ones.
     *
     * @return list<class-string<AgentState>>
     */
    private function baseStateClasses(): array
    {
        $classes = [
            $this->baseStates[0],
            ...$this->contributedBaseStates(),
            ...array_slice($this->baseStates, 1),
        ];

        $keys = [];

        foreach ($classes as $class) {
            if ($this->hasInvalidBaseState($class)) {
                throw InvalidBaseState::for($class);
            }

            $key = StateTypeCatalogue::keyOf($class);

            if ($this->hasDuplicateStateKey($keys, $key)) {
                throw InvalidBaseState::repeated($key);
            }

            $keys[$key] = true;
        }

        return $classes;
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
        $values = StatePropertyAccess::of($state);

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

    private function rootedRecords(FrameRecordList $records, SessionStart $start): FrameRecordList
    {
        if ($records->hasBottomOf(StateTypeCatalogue::keyOf(RootState::class))) {
            return $records;
        }

        return $records->withRootBelow($this->baseFrameOf($this->states->makeAs(RootState::class, $start), true));
    }

    /**
     * @param  list<FrameRecord>  $stored
     * @return list<FrameRecord>
     */
    private function orderedFrames(array $stored, SessionStart $start): array
    {
        $bases = [];

        foreach ($this->baseStateClasses() as $position => $class) {
            $key = StateTypeCatalogue::keyOf($class);
            $base = array_find($stored, fn (FrameRecord $record) => $record->typeKey === $key);
            $bases[$key] = $base ?? $this->baseFrameOfClass($class, $start, $position === 0);
        }

        $work = collect($stored)->reject(fn (FrameRecord $record) => isset($bases[$record->typeKey]))->all();

        $baseFrames = array_values($bases);
        $workFrames = array_values($work);

        return [
            ...$baseFrames,
            ...$workFrames,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $ordered
     * @param  array<array-key, mixed>  $stored
     */
    private function hasSameOrder(array $ordered, array $stored): bool
    {
        return $ordered === $stored;
    }

    /** @param  class-string<AgentState>  $class */
    private function hasInvalidBaseState(string $class): bool
    {
        return ! $this->reflectors->is($class, BaseState::class) || ! StateBuilder::startsFrom($class, SessionStart::class);
    }

    /** @param  array<array-key, mixed>  $keys */
    private function hasDuplicateStateKey(array $keys, string $key): bool
    {
        return isset($keys[$key]);
    }
}
