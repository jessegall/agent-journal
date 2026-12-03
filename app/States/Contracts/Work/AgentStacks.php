<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\Actors\ActorReference;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\Exceptions\FrameNotHeld;
use App\States\References\Exceptions\ActivationRefused;

/**
 * Pushes a state onto the calling agent's own stack, inside the caller's StackTransactionRunner, under the stack's row
 * lock.
 */
interface AgentStacks
{
    /**
     * Puts the state on top of the agent's stack for the target.
     */
    public function push(StackTarget $target, AgentState $state): void;

    /**
     * Pushes a state the caller requires: afterwards the stack holds it as live work for its own agent, the state
     * already there included, or the activation is refused and rolls back.
     *
     * @throws ActivationRefused
     */
    public function activate(StackTarget $target, AgentState $state): void;

    /**
     * Brings the live frame of the state back on top of the agent's stack for the target, with its own values.
     *
     * @throws FrameNotHeld when the stack holds no live frame for the state
     */
    public function lift(StackTarget $target, AgentState $state): void;

    /**
     * Pushes a state the caller requires onto each stack the acting actor works in now, as activate does; an actor
     * that runs no session gets nothing.
     *
     * @throws ActivationRefused
     */
    public function activateForCaller(AgentState $state): void;

    /**
     * Brings the state's live frame back on top of each stack the acting actor works in now, as lift does.
     *
     * @throws FrameNotHeld when such a stack holds no live frame for the state
     */
    public function liftForCaller(AgentState $state): void;

    /**
     * Pushes onto the stacks of another actor's running sessions, such as the actor a message is addressed to;
     * nothing when it runs no session.
     */
    public function pushFor(ActorReference $actor, AgentState $state): void;

    /**
     * Pushes onto the stack of one running session of another actor, such as the session a model change is for.
     */
    public function pushForSession(StackTarget $target, AgentState $state): void;

    /**
     * Pushes onto each stack the actor works in now that does not already hold a frame of the state.
     */
    public function pushOnceFor(ActorReference $actor, AgentState $state): void;

    /**
     * Pushes onto the session's stack unless it already holds a frame of the state.
     */
    public function pushOnceForSession(StackTarget $target, AgentState $state): void;

    /**
     * Takes the live frame of the state off the stack of one running session of another actor as done, such as a
     * Resume ends the hold a Stop put on it.
     *
     * @throws FrameNotHeld when the stack holds no live frame for the state
     */
    public function releaseForSession(StackTarget $target, AgentState $state): void;

    /**
     * Pushes onto one stack of another actor, and only while every stack it works in rests on its bottom state: work
     * offered to an actor that is busy is left for later.
     */
    public function offerFor(ActorReference $actor, AgentState $state): void;
}
