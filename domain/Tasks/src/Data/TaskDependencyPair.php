<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The two tasks of one wait: the task that waits and the task it waits on.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependencyPair extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $dependentTaskId,
        #[Ulid]
        public readonly string $prerequisiteTaskId,
    ) {}
}
