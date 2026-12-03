<?php

declare(strict_types=1);

namespace Tests\Fixtures\StatePushes;

use App\States\AgentState;
use App\States\Contracts\Work\AgentStacks;
use App\States\Data\StackTarget;

final readonly class WritesStack
{
    public function __construct(private AgentStacks $stacks) {}

    public function start(StackTarget $target, AgentState $state): void
    {
        $this->stacks->push($target, $state);
        $this->stacks->pushForSession($target, $state);
    }

    public function normalCollection(\Illuminate\Support\Collection $items): void
    {
        $items->count();
    }
}
