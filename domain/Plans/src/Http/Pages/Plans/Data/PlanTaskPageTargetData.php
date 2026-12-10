<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Data;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task of a plan as the plan shows it: its number, title, brief and state, the way back to the plan with the plan's
 * own query, and the task's own page.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanTaskPageTargetData extends Data
{
    public function __construct(
        public readonly string $planNumber,
        public readonly string $planUrl,
        public readonly string $taskUrl,
        public readonly string $number,
        public readonly string $title,
        public readonly string $brief,
        public readonly TaskStatus $status,
    ) {}
}
