<?php

declare(strict_types=1);

namespace App\Deprecated\States\Frames;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Contracts\Work\ConditionalState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Engine\Enums\NoSubject;
use App\Deprecated\States\Exceptions\InvalidBehaviourList;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StateLoading\StatePropertyAccess;
use App\Deprecated\States\StateParticipant;
use App\Deprecated\Support\Storage\FrameRecord;
use Carbon\CarbonImmutable;
use App\Deprecated\States\Frames\Frame;

/**
 * One state on a stack, with the frame id it is stored under, its state type and the time it entered the stack, which
 * never changes while the frame lives; the state and its type are its identity.
 *
 * @deprecated
 */
final readonly class Frame
{
    public function __construct(
        public string $id,
        public string $typeKey,
        public AgentState $state,
        public CarbonImmutable $enteredAt,
        private bool $isBottom = false,
        public int $schemaVersion = 1,
        private bool $isTypeEnabled = true,
    ) {}

    /**
     * The frame of a stored record, with whether its state type runs now as the restore found it.
     */
    public static function restored(FrameRecord $record, AgentState $state, bool $isTypeEnabled = true): self
    {
        return new self(
            $record->id,
            $record->typeKey,
            $state,
            $record->enteredAt,
            $record->isBottom,
            $record->schemaVersion,
            $isTypeEnabled,
        );
    }

    public function record(): FrameRecord
    {
        $values = StatePropertyAccess::of($this->state);

        return new FrameRecord(
            $this->id,
            $this->typeKey,
            $this->subject(),
            $this->isBottom,
            $this->schemaVersion,
            $this->enteredAt,
            $values,
        );
    }

    public function isBottom(): bool
    {
        return $this->isBottom;
    }

    public function typeKey(): string
    {
        return $this->typeKey;
    }

    /**
     * The subject run the frame's state is about, as the state answers it.
     */
    public function subject(): SubjectReference|NoSubject
    {
        return self::subjectOf($this->state);
    }

    /**
     * The subject run a state is about, none for a state about no subject.
     */
    public static function subjectOf(AgentState $state): SubjectReference|NoSubject
    {
        if (self::isSubjectState($state)) {
            return $state->subject();
        }

        return NoSubject::None;
    }

    /**
     * Whether both frames hold the same state: its type about the same subject run.
     */
    public function isFor(self $other): bool
    {
        return $this->typeKey === $other->typeKey && $this->subject() == $other->subject();
    }

    /**
     * Whether a push of the other frame finds this one in place of adding it: a unique state of the same type, or a
     * unique subject state of the same type whose subject the pushed one is about.
     */
    public function keepsOneFrameFor(self $pushed): bool
    {
        if ($this->hasDifferentStateType($pushed)) {
            return false;
        }

        if ($this->isUniqueState()) {
            return true;
        }

        $subject = $pushed->subject();

        return $this->state instanceof UniqueSubjectState
            && $subject instanceof SubjectReference
            && $subject->id === $this->state->stateSubject()->id;
    }

    public function isFinished(): bool
    {
        return $this->state instanceof FinishingState && $this->state->isFinished();
    }

    /**
     * Whether the state may run now: not while its state type is switched off, and otherwise always, unless it is a
     * conditional state that answers it is switched off.
     */
    public function isEnabled(): bool
    {
        return $this->isTypeEnabled && (! $this->state instanceof ConditionalState || $this->state->isEnabled());
    }

    /**
     * Whether a hook asks this frame: its work is not done and it may run now. A frame that is not live stays stored.
     */
    public function isLive(): bool
    {
        return ! $this->isFinished() && $this->isEnabled();
    }

    /**
     * @return list<StateParticipant>
     */
    public function participants(): array
    {
        $behaviours = $this->state->behaviours();
        $this->assertBehaviourList($behaviours);

        return [
            $this->state,
            ...$behaviours,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $behaviours
     */
    private function assertBehaviourList(array $behaviours): void
    {
        if (! $this->isBehaviourList($behaviours)) {
            throw InvalidBehaviourList::for($this->state::class);
        }

        foreach ($behaviours as $behaviour) {
            if (! $this->isBehaviour($behaviour)) {
                throw InvalidBehaviourList::for($this->state::class);
            }
        }
    }

    /** @phpstan-assert-if-true SubjectState $state */
    private static function isSubjectState(AgentState $state): bool
    {
        return $state instanceof SubjectState;
    }

    /** @phpstan-assert-if-true UniqueState $this->state */
    private function isUniqueState(): bool
    {
        return $this->state instanceof UniqueState;
    }

    private function hasDifferentStateType(Frame $pushed): bool
    {
        return $this->typeKey !== $pushed->typeKey;
    }

    /** @param  array<array-key, mixed>  $behaviours */
    private function isBehaviourList(array $behaviours): bool
    {
        return (bool) (array_is_list($behaviours));
    }

    /** @phpstan-assert-if-true Behaviour $behaviour */
    private function isBehaviour(mixed $behaviour): bool
    {
        return $behaviour instanceof Behaviour;
    }
}
