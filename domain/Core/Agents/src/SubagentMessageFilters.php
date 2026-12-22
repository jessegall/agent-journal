<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Models\SubagentMessage;

/**
 * Which messages between agents and their subagents to read.
 *
 * @extends ResourceFilters<SubagentMessage>
 */
final readonly class SubagentMessageFilters extends ResourceFilters
{
    /**
     * Every message between an agent and a subagent, the first written first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * What the subagent and the agent that started it wrote each other, the first written first.
     */
    public static function withSubagent(string $agentId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withSubagent($agentId));
    }
}
