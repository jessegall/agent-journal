<?php

declare(strict_types=1);

namespace Tests\Fixtures\Skills;

use App\States\AgentState;
use App\States\Contracts\Work\AgentStacks;
use App\Actors\ActorReference;
use App\States\Data\StackTarget;

/**
 * An agent stack that only records what was pushed, for listeners tested outside a hook call.
 */
final class RecordingStack implements AgentStacks
{
    /**
     * @var list<AgentState>
     */
    public array $pushed = [];

    /**
     * @var list<AgentState>
     */
    public array $lifted = [];

    /**
     * @var list<AgentState>
     */
    public array $released = [];

    public function push(StackTarget $target, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function activate(StackTarget $target, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function lift(StackTarget $target, AgentState $state): void
    {
        $this->lifted[] = $state;
    }

    public function activateForCaller(AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function liftForCaller(AgentState $state): void
    {
        $this->lifted[] = $state;
    }

    public function pushFor(ActorReference $actor, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function pushForSession(StackTarget $target, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function pushOnceFor(ActorReference $actor, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function pushOnceForSession(StackTarget $target, AgentState $state): void
    {
        $this->pushed[] = $state;
    }

    public function releaseForSession(StackTarget $target, AgentState $state): void
    {
        $this->released[] = $state;
    }

    public function offerFor(ActorReference $actor, AgentState $state): void
    {
        $this->pushed[] = $state;
    }
}
