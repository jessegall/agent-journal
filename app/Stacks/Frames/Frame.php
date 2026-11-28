<?php

declare(strict_types=1);

namespace App\Stacks\Frames;

use App\Bus\Contracts\Command;
use App\Contracts\Events\Event;
use App\Engine\Enums\NoSubject;
use App\Engine\Enums\StackMoment;
use App\Stacks\AgentState;
use App\Stacks\Contracts\Work\ConditionalState;
use App\Stacks\Contracts\Work\UniqueState;
use App\Stacks\Contracts\Work\UniqueSubjectState;
use App\Stacks\Decisions\Contracts\AnswerPart;
use App\Stacks\Declarations\StateMethod;
use App\Stacks\Exceptions\StateAnswerRefused;
use App\Stacks\References\SubjectReference;
use App\Stacks\StateLoading\StateValues;
use App\Stacks\Support\StateReturnedParts;
use App\Support\Inputs\Contracts\HookInput;
use App\Support\Reflector;
use App\Support\Storage\FrameRecord;
use Carbon\CarbonImmutable;

/**
 * One state on a stack, with the frame id it is stored under, its state type and the time it entered the stack, which
 * never changes while the frame lives; the state and its type are its identity.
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
        return new FrameRecord(
            $this->id,
            $this->typeKey,
            $this->subject(),
            $this->isBottom,
            $this->schemaVersion,
            $this->enteredAt,
            StateValues::of($this->state),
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
        return $this->state->subject();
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
        if ($this->typeKey !== $pushed->typeKey) {
            return false;
        }

        if ($this->state instanceof UniqueState) {
            return true;
        }

        $subject = $pushed->subject();

        return $this->state instanceof UniqueSubjectState
            && $subject instanceof SubjectReference
            && $subject->id === $this->state->stateSubject()->id;
    }

    public function isFinished(): bool
    {
        return $this->state->isFinished();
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
     * What the state's method for the hook returns, which its one caller reads.
     *
     * @return AnswerPart|Command<mixed>|Event|AgentState|iterable<AnswerPart|Command<mixed>|Event|AgentState>
     */
    public function answer(HookInput $input): AnswerPart|Command|Event|AgentState|iterable
    {
        return $input->answerBy($this->state);
    }

    /**
     * The state's method that answers a moment of its frame's life.
     */
    public function momentMethod(StackMoment $moment): StateMethod
    {
        return StateMethod::fromMethod($this->state::class, Reflector::of($this->state)->method($moment->value));
    }

    /**
     * The commands and events the state answers a moment of its frame's life with: nothing, one returned straight, or
     * each it yielded.
     *
     * @return list<Command<mixed>|Event>
     *
     * @throws StateAnswerRefused when it answered an array or anything but a command or an event
     */
    public function answerMoment(StackMoment $moment): array
    {
        $method = $this->state::class.'::'.$moment->value;

        $effects = StateReturnedParts::of(match ($moment) {
            StackMoment::Enter => $this->state->onEnter(),
            StackMoment::Resume => $this->state->onResume(),
            StackMoment::Exit => $this->state->onExit(),
        }, $method);

        foreach ($effects as $effect) {
            if (! $effect instanceof Command && ! $effect instanceof Event) {
                throw StateAnswerRefused::notAnEffect($method, $effect);
            }
        }

        return $effects;
    }

    /**
     * What the state's method for a moment of its frame's life returned, as it returned it, for the answer driver.
     */
    public function momentReturn(StackMoment $moment): mixed
    {
        return match ($moment) {
            StackMoment::Enter => $this->state->onEnter(),
            StackMoment::Resume => $this->state->onResume(),
            StackMoment::Exit => $this->state->onExit(),
        };
    }

    /**
     * What the state's listener for the fact returns: nothing, a command or several, which its one caller checks.
     */
    public function answerEvent(Event $event, string $method): mixed
    {
        return $this->state->{$method}($event);
    }
}
