<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\Support\Data\RecordIdentity;
use PhpOption\Option;

/**
 * Which state of a type a stack is working in now: the highest frame of that type whose work is not done, covered or
 * not. A domain asks for its own type key, so its current task or plan is read from the stack, never stored.
 *
 * @deprecated
 */
interface CurrentState
{
    /**
     * @return Option<Frame> none when the stack is closed or holds no live frame of the type
     */
    public function of(StackTarget $target, string $typeKey): Option;

    /**
     * The live frame of the state class's type on the acting actor's first stack.
     *
     * @param  class-string<AgentState>  $stateClass
     * @return Option<Frame> none for an actor that runs no session, or a stack without such a frame
     */
    public function ofCaller(string $stateClass): Option;

    /**
     * The record the caller's live frame of this work state works on now, such as the plan in focus.
     *
     * @param  class-string<AgentState&WorkState>  $class
     * @return Option<RecordIdentity> none for an actor that runs no session, or a stack without such a frame
     */
    public function recordOfCaller(string $class): Option;

    /**
     * The state the stack answers from now: its highest frame whose work is not done.
     *
     * @return Option<Frame> none when the stack is closed or holds no live frame
     */
    public function top(StackTarget $target): Option;

    /**
     * @return Option<RecordIdentity>
     */
    public function record(StackTarget $target): Option;
}
