<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Agents\Data\AgentText;

/**
 * What a started agent is told about the journal at every context start: it reaches the journal through its MCP tools
 * alone. It names no token and no path.
 */
final readonly class McpInstructions
{
    /**
     * The guidance every agent is given: the journal is reached through its MCP tools alone.
     */
    public function forCaller(): AgentText
    {
        return AgentText::of('core.mcp.instructions');
    }
}
