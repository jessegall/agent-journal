<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of tasks by the list's filters, with how many match and the last page.
 */
#[TypeScript]
final class TaskListView extends Data
{
    /**
     * @param  list<TaskRow>  $rows
     */
    public function __construct(
        #[DataCollectionOf(TaskRow::class)]
        public readonly array $rows,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}
}
