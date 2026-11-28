<?php

declare(strict_types=1);

namespace Tests\Fixtures\Skills;

use App\Stacks\AgentState;
use App\Stacks\Contracts\Work\AgentStacks;
use App\Support\ActorReference;
use App\Values\StackTarget;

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

    public function offerFor(ActorReference $actor, AgentState $state): void
    {
        $this->pushed[] = $state;
    }
}
