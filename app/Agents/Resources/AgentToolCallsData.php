<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's tool call log, newest first, under the agent's name.
 */
#[TypeScript]
final class AgentToolCallsData extends Resource
{
    /**
     * @param  list<AgentToolCallRowData>  $calls
     */
    public function __construct(
        public readonly string $agentName,
        #[DataCollectionOf(AgentToolCallRowData::class)]
        public readonly array $calls,
    ) {}

    /**
     * @param  Collection<int, AgentToolCall>  $calls
     */
    public static function fromAgentToolCalls(Agent $agent, Collection $calls): self
    {
        $rows = $calls->map(fn (AgentToolCall $call) => AgentToolCallRowData::fromAgentToolCall($call));

        return new self($agent->name, array_values($rows->all()));
    }
}
