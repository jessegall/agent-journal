<?php

declare(strict_types=1);

namespace Tests\Fixtures\Assignments\WriteBoundary;

use App\Assignments\Contracts\AssignmentStorage;
use App\Deprecated\States\AgentState;

/**
 * A state that holds the assignment store, which the assignment write check refuses.
 */
final class AssignsFromAState extends AgentState
{
    public function storeName(AssignmentStorage $store): string
    {
        return $store::class;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
