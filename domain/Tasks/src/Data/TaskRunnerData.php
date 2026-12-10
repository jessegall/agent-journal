<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actor running a task's current run now, as the task reader names it; the label is absent when the caller may
 * not see that agent's name.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskRunnerData extends Data
{
    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string|null $actorLabel = null,
    ) {}
}
