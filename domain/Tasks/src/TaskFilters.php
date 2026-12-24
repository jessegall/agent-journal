<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Which tasks to read.
 *
 * @extends ResourceFilters<Task>
 */
final readonly class TaskFilters extends ResourceFilters
{
    /**
     * The lowest number first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->lowestNumberFirst());
    }

    /**
     * Keeps the tasks that have not ended.
     */
    public function notEnded(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->notEnded());
    }
}
