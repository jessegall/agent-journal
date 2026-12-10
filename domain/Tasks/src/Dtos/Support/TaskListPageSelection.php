<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * One page of a list of tasks.
 *
 * @deprecated
 */
final readonly class TaskListPageSelection
{
    public function __construct(
        public TaskListQuery $list,
        public RecordPage $page,
    ) {}
}
