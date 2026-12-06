<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentToolCall;
use App\Resolvers\Agents\AgentToolCallResolver;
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
     * @param  list<AgentToolCallListItemData>  $items
     */
    public function __construct(
        public readonly string $agentName,
        #[DataCollectionOf(AgentToolCallListItemData::class)]
        public readonly array $items,
    ) {}

    /**
     * The agent's newest tool calls.
     */
    public static function ofAgent(Agent $agent): self
    {
        $calls = AgentToolCallResolver::newestOf(ActorReference::of($agent))->resolve();

        return self::fromAgentToolCalls($agent, $calls);
    }

    /**
     * @param  Collection<int, AgentToolCall>  $calls
     */
    public static function fromAgentToolCalls(Agent $agent, Collection $calls): self
    {
        $agentResource = $agent->asResource();

        return self::from(['agentName' => $agentResource->name, 'items' => $calls->values()]);
    }
}
