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
 *
 * @deprecated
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
        #[Ulid]
        public readonly string|Optional $selectedId = new Optional(),
        public readonly TaskGraphSuggestion|Optional $suggestion = new Optional(),
        public readonly TaskGraphDestination|Optional $destinations = new Optional(),
    ) {}

    /**
     * This graph with the steps its reader may take on it, and the suggestion those steps act on when there is one.
     */
    public function withEditing(TaskGraphDestination $destinations, TaskGraphSuggestion|Optional $suggestion): self
    {
        return new self(
            $this->planId,
            $this->version,
            $this->nodes,
            $this->edges,
            $this->selectedId,
            $suggestion,
            $destinations,
        );
    }
}
