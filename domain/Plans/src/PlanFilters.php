<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Which plans to read.
 *
 * @extends ResourceFilters<Plan>
 */
final readonly class PlanFilters extends ResourceFilters
{
    /**
     * The newest plan first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * Gives each plan with its phases and the ids of their tasks.
     */
    public function withTasks(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withTasksInOrder());
    }
}
