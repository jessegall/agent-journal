<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRow;
use App\States\AgentStack;
use App\States\HookAnswer;

/**
 * A hook call with its agent's stack restored as the call found it.
 */
final readonly class RestoredCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRow $row,
        public AgentStack $stackBefore,
    ) {}

    /**
     * The call with the walk's final answer.
     */
    public function walked(HookAnswer $answer): WalkedCall
    {
        return new WalkedCall(
            $this->call,
            $this->row,
            $this->stackBefore,
            $answer,
        );
    }
}
