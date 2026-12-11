<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\Contracts\Work\CurrentState;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\States\Data\StackTarget;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A current-state read for tests: one stack target works on the given frames, keyed by type; every other target and
 * type has none.
 */
final readonly class FixedCurrentState implements CurrentState
{
    /**
     * @param  array<string, Frame>  $frames  the current frame of each type on the target's stack
     */
    public function __construct(private StackTarget $target, private array $frames) {}

    public function of(StackTarget $target, string $typeKey): Option
    {
        return $target == $this->target && isset(
            $this->frames[$typeKey],
        ) ? new Some($this->frames[$typeKey]) : None::create();
    }

    public function ofCaller(string $stateClass): Option
    {
        return $this->of($this->target, StateTypeCatalogue::keyOf($stateClass));
    }

    public function recordOfCaller(string $stateClass): Option
    {
        return None::create();
    }

    public function top(StackTarget $target): Option
    {
        return $target == $this->target && $this->frames !== [] ? new Some(
            $this->frames[array_key_last($this->frames)],
        ) : None::create();
    }

    public function record(StackTarget $target): Option
    {
        return None::create();
    }
}
