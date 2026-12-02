<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRow;
use App\States\AgentStack;

/**
 * A hook call answered for the first time.
 */
final readonly class PreparedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRow $row,
    ) {}

    public function restored(AgentStack $stackBefore): RestoredCall
    {
        return new RestoredCall($this->call, $this->row, $stackBefore);
    }
}
