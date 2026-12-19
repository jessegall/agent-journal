<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Tasks\Models\Task;

/**
 * Which tasks to read.
 *
 * @extends ResourceFilters<Task>
 */
final readonly class TaskFilters extends ResourceFilters
{
    /**
     * Every task, the lowest number first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->lowestNumberFirst());
    }

    /**
     * Keeps the tasks that have not ended.
     */
    public function notEnded(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->notEnded());
    }
}
