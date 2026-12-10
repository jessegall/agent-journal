<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRecord;

/**
 * A hook call holding its agent's locked stack row.
 *
 * @deprecated
 */
final readonly class LockedCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRecord $record,
    ) {}

    public function prepared(): PreparedCall
    {
        return new PreparedCall($this->call, $this->record);
    }
}
