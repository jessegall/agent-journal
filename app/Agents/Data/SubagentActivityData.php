<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Resources\AgentToolCallRowData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tool calls a delegated job's child made while the job ran, newest first and at most a log's worth.
 */
#[TypeScript]
final class SubagentActivityData extends Data
{
    /**
     * @param  list<AgentToolCallRowData>  $calls
     */
    public function __construct(
        public readonly string $jobId,
        #[DataCollectionOf(AgentToolCallRowData::class)]
        public readonly array $calls,
    ) {}
}
