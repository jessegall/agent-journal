<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordToolCall;

use App\Agents\AgentCommand;
use App\Agents\Dtos\RecordedToolCall;

/**
 * Keeps one MCP tool call of an agent in its tool call log; only an agent's MCP call runs it.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class RecordToolCallCommand extends AgentCommand
{
    public function __construct(public string $agentId, public RecordedToolCall $call) {}
}
