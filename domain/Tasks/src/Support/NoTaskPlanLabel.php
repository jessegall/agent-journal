<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Tasks\Contracts\TaskPlanLabel;

/**
 * A task's plan label while no domain keeps plans, such as with Plans switched off: there is none.
 */
final readonly class NoTaskPlanLabel implements TaskPlanLabel
{
    public function labelOf(string $taskId): string|null
    {
        return null;
    }
}
