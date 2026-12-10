<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task in the list: its number, title and state, the agent whose focus it is in, and its project's label where the
 * list names one.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskItem extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly string|null $focusedBy = null,
        public readonly string|null $project = null,
    ) {}
}
