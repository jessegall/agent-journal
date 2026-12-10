<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One wait of a graph, drawn from the task that must finish to the task that waits for it, and whether it is met.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskGraphEdge extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $prerequisiteId,
        #[Ulid]
        public readonly string $dependentId,
        public readonly bool $isSatisfied,
    ) {}
}
