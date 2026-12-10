<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Agents\AgentContext;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\States\Contracts\Work\CurrentState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Frames\Frame;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Mcp\Support\McpCatalogue;

/**
 * The calling agent's overview: who it is in this session, the state its stack answers from, and each owner's
 * section of counts. It reads; it changes nothing and shows no other agent's numbers.
 *
 * @deprecated
 */
final readonly class McpOverviewReader
{
    public function __construct(
        private AgentContext $agent,
        private CurrentState $states,
        private McpCatalogue $catalogue,
        private Container $container,
    ) {}

    public function read(): ToolResult
    {
        $sections = [];

        foreach ($this->catalogue->overviewContributionClasses() as $className) {
            $contribution = $this->container->make($className);
            $sections[$contribution->section()] = $contribution->read()->structuredContent();
        }

        return ToolResult::succeeded([
            'agent_id' => $this->agent->agentId,
            'session_id' => $this->agent->sessionId,
            'stack_state' => $this->states->top(new StackTarget($this->agent->agentId, $this->agent->sessionId))
                ->map(fn (Frame $frame) => $frame->typeKey)
                ->getOrElse(null),
            'sections' => (object) $sections,
        ], []);
    }
}
