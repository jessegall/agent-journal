<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\NextTaskReader;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the place of each of the tasks in the line of its agent, from 1, by the task's id; a task in no line is left out.
 *
 * @implements ResultFormat<Collection<string, int>>
 */
final readonly class TaskPlacesInLine implements ResultFormat
{
    public function __construct(private NextTaskReader $next) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Task> $tasks
         */
        $tasks = $filters->recordsOf($query);

        return new Collection($this->next->placesInLine($tasks));
    }
}
