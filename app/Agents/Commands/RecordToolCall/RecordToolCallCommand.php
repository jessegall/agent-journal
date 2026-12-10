<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordToolCall;

use App\Agents\AgentCommand;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * Keeps one MCP tool call of an agent in its tool call log; only an agent's MCP call runs it.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class RecordToolCallCommand extends AgentCommand
{
    public function __construct(public string $agentId, public RecordedToolCall $call) {}
}
