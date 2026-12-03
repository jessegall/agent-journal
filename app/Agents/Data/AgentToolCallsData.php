<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's tool call log, newest first, under the agent's name.
 */
#[TypeScript]
final class AgentToolCallsData extends Data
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
