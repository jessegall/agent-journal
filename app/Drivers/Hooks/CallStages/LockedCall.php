<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRow;

/**
 * A hook call holding its agent's locked stack row.
 */
final readonly class LockedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRow $row,
    ) {}

    public function prepared(): PreparedCall
    {
        return new PreparedCall($this->call, $this->row);
    }
}
