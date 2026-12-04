<?php

declare(strict_types=1);

namespace App\States\Decisions;

use App\States\AgentState;
use App\States\Contracts\Work\StackWork;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Enums\PlacementMode;
use App\Support\Data\RecordIdentity;

final readonly class WorkPlacement implements StackWork
{
    public function __construct(
        public AgentState&UniqueSubjectState $state,
        public PlacementMode $mode,
    ) {}

    public function matches(RecordIdentity $subject): bool
    {
        return $this->state->stateSubject()->isSameAs($subject);
    }
}
