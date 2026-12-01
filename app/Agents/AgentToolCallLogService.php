<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Values\RecordedToolCall;
use App\Models\Agents\AgentToolCall;
use App\Support\ActorReference;

/**
 * An agent's rolling log of its MCP tool calls: each call is kept, and the log holds only the newest
 * AgentToolCall::LOG_LIMIT of them.
 */
final readonly class AgentToolCallLogService
{
    public function record(ActorReference $agent, RecordedToolCall $call): void
    {
        AgentToolCall::create($agent, $call);

        foreach (AgentToolCall::findPastLimitOf($agent) as $older) {
            $older->drop();
        }
    }
}
