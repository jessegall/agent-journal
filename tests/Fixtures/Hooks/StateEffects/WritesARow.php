<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StateEffects;

use App\States\AgentState;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use Illuminate\Database\Eloquent\Model;

/**
 * A state that writes a model row itself, which the state effects check refuses.
 */
final class WritesARow extends AgentState
{
    public function __construct(private readonly Model $row) {}

    public function onStopRequested(StopRequested $input): Decision
    {
        $this->row->save();

        return Decision::delegate();
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
