<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Tasks\Data\TaskDependencyPair;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What undoes an applied suggestion: the waits to add back and to remove again, valid only at the version it left.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanGraphUndo extends Data
{
    /**
     * @param  list<TaskDependencyPair>  $added
     * @param  list<TaskDependencyPair>  $removed
     */
    public function __construct(
        public readonly string $version,
        #[DataCollectionOf(TaskDependencyPair::class)]
        public readonly array $added,
        #[DataCollectionOf(TaskDependencyPair::class)]
        public readonly array $removed,
    ) {}
}
