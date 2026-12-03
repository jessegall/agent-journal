<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tasks of one plan and their waits as a graph reader draws them: the plan, a version that changes with any task
 * state or wait, the nodes and edges, the selected task, and the address a task opens back to. A suggestion and its
 * step addresses come only when a service gives them.
 */
#[TypeScript]
final class TaskGraph extends Data
{
    /**
     * @param  list<TaskGraphNode>  $nodes
     * @param  list<TaskGraphEdge>  $edges
     */
    public function __construct(
        #[Ulid]
        public readonly string $planId,
        public readonly string $version,
        #[DataCollectionOf(TaskGraphNode::class)]
        public readonly array $nodes,
        #[DataCollectionOf(TaskGraphEdge::class)]
        public readonly array $edges,
        public readonly string $returnAddress,
        #[Ulid]
        public readonly string|Optional $selectedId = new Optional(),
        public readonly TaskGraphSuggestion|Optional $suggestion = new Optional(),
        public readonly TaskGraphDestinations|Optional $destinations = new Optional(),
    ) {}
}
