<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Contracts\Work\CurrentState as CurrentStateContract;
use App\Deprecated\States\Contracts\Work\WorkState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\Support\Data\RecordIdentity;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\States\StackRestorer;
use App\Deprecated\States\CallerStackTargetReader;
use App\Deprecated\States\StateTypeCatalogue;

/**
 * Reads a stack's current state of a type from the top down, without a lock and without writing.
 *
 * @deprecated
 */
final readonly class CurrentState implements CurrentStateContract
{
    use ResolvesTargetStacks;

    public function __construct(private StackRestorer $restorer, private CallerStackTargetReader $targets) {}

    public function of(StackTarget $target, string $typeKey): Option
    {
        return $this->highestLive($target, fn (Frame $frame) => $frame->typeKey() === $typeKey);
    }

    public function ofCaller(string $class): Option
    {
        $target = $this->targets->ofCaller()[0] ?? null;

        if ($target === null) {
            return None::create();
        }

        return $this->of($target, StateTypeCatalogue::keyOf($class));
    }

    public function recordOfCaller(string $class): Option
    {
        return $this->ofCaller($class)->flatMap($this->workRecord(...));
    }

    public function top(StackTarget $target): Option
    {
        return $this->activeStackOf($target)->map($this->topOf(...));
    }

    public function record(StackTarget $target): Option
    {
        return $this->activeStackOf($target)->flatMap($this->recordOf(...));
    }

    /**
     * @return Option<RecordIdentity>
     */
    private function workRecord(Frame $frame): Option
    {
        if ($this->hasNoLiveWork($frame)) {
            return None::create();
        }

        return new Some($frame->state->stateSubject());
    }

    /**
     * @param  Closure(Frame): bool  $matches
     * @return Option<Frame>
     */
    private function highestLive(StackTarget $target, Closure $matches): Option
    {
        $stacks = $this->activeStackOf($target);

        return $stacks->flatMap(function (AgentStackRecord $stack) use ($matches): Option {
            $restored = $this->restorer->restore($stack->frames, $stack->target);

            foreach (array_reverse($restored->frames()) as $frame) {
                if (! $matches($frame)) {
                    continue;
                }

                if ($frame->isLive()) {
                    return new Some($frame);
                }
            }

            return None::create();
        });
    }

    private function topOf(AgentStackRecord $stackRecord): Frame
    {
        $stack = $this->restorer->restore($stackRecord->frames, $stackRecord->target);

        return $stack->top();
    }

    /**
     * The record the newest frame of the stack that names one works on.
     *
     * @return Option<RecordIdentity>
     */
    private function recordOf(AgentStackRecord $stackRecord): Option
    {
        $frames = $this->restorer->restore($stackRecord->frames, $stackRecord->target)->frames();

        foreach (array_reverse($frames) as $frame) {
            $record = $this->workRecord($frame);

            if ($record->isDefined()) {
                return $record;
            }
        }

        return None::create();
    }

    /** @phpstan-assert-if-false =WorkState $frame->state */
    private function hasNoLiveWork(Frame $frame): bool
    {
        return ! $frame->isLive() || ! $frame->state instanceof WorkState;
    }
}
