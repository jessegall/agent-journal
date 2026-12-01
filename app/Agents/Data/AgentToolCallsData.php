<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Models\Agents\AgentToolCall;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's tool call log, newest first.
 */
#[TypeScript]
final class AgentToolCallsData extends Data
{
    /**
     * @param  list<AgentToolCallRowData>  $calls
     */
    public function __construct(
        #[DataCollectionOf(AgentToolCallRowData::class)]
        public readonly array $calls,
    ) {}

    /**
     * @param  Collection<int, AgentToolCall>  $calls
     */
    public static function fromAgentToolCalls(Collection $calls): self
    {
        $rows = $calls->map(fn (AgentToolCall $call) => AgentToolCallRowData::fromAgentToolCall($call));

        return new self(array_values($rows->all()));
    }
}
