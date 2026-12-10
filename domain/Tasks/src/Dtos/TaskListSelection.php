<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use App\Mcp\Support\ToolArgumentSet;
use App\Support\NumberedPage;
use Domain\Tasks\Enums\TaskHolderChoice;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * Which tasks to list: a title search, the states to keep (none means every state), who holds them, and the page.
 *
 * @deprecated
 */
final class TaskListSelection extends Dto
{
    /**
     * @param  list<TaskStatus>  $states
     */
    public function __construct(
        public readonly string|null $search = null,
        public readonly array $states = [],
        public readonly NumberedPage $page = new NumberedPage(),
        public readonly TaskHolderChoice $holder = TaskHolderChoice::Any,
    ) {}

    public static function filtersOf(ToolArgumentSet $filters): self
    {
        $search = $filters->optionalString('search');
        $states = array_map(TaskStatus::from(...), $filters->list('states'));
        $page = new NumberedPage($filters->positiveInteger('page'), $filters->positiveInteger('per_page'));

        return new self(search: $search, states: $states, page: $page);
    }
}
