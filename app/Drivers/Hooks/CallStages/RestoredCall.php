<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Agents\Models\AgentStackRecord;
use App\States\AgentStack;
use App\States\HookReply;

/**
 * A hook call with its agent's stack restored as the call found it.
 *
 * @deprecated
 */
final readonly class RestoredCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRecord $record,
        public AgentStack $stackBefore,
    ) {}

    /**
     * The call with the walk's final answer.
     */
    public function walked(HookReply $reply): WalkedCall
    {
        return new WalkedCall(
            $this->call,
            $this->record,
            $this->stackBefore,
            $reply,
        );
    }
}
