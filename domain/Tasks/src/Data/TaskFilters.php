<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\NumberedPaging;
use Domain\Tasks\Enums\TaskHolderFilter;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Dto;

/**
 * Which tasks to list: a title search, the states to keep (none means every state), who holds them, and the page.
 */
final class TaskFilters extends Dto
{
    /**
     * @param  list<TaskStatus>  $states
     * @param  list<string>  $environmentIds  the environments of the bindings tasks were made through; none for all
     */
    public function __construct(
        public readonly string|null $search = null,
        public readonly array $states = [],
        public readonly NumberedPaging $page = new NumberedPaging(),
        public readonly array $environmentIds = [],
        public readonly TaskHolderFilter $holder = TaskHolderFilter::Any,
    ) {}
}
