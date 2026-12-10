<?php

declare(strict_types=1);

namespace Tests\Fixtures\StatePushes;

use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\StatePushOwner as Pushes;
use App\States\AgentStack;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\Support\Storage\FrameRecordList;
use App\Support\Ticks\TickingTypeList;
use Illuminate\Support\Collection;

final readonly class WritesStack
{
    public function __construct(private Pushes $stacks) {}

    public function start(StackTarget $target, AgentState $state): void
    {
        $this->stacks->prepare('attempt', $target, $state);
        $writer = $this->stacks->persistNext(...);
        $writer('attempt');
    }

    /**
     * @param Collection<int, AgentState> $items
     */
    public function normalCollection(Collection $items, AgentState $state): void
    {
        $items->push($state);
    }

    public function store(StackTarget $target, FrameRecordList $records, TickingTypeList $ticking): void
    {
        AgentStackRecord::create($target, $records, $ticking);
    }

    public function edit(AgentStack $stack, AgentState $state): AgentStack
    {
        return $stack->withStateOnTop($state);
    }

    public function handOff(callable $accept): void
    {
        $accept($this->stacks);
    }
}
