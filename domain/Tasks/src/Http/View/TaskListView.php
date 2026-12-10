<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of tasks by the list's filters, with how many match and the last page.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskListView extends Data
{
    /**
     * @param  list<TaskItem>  $items
     */
    public function __construct(
        #[DataCollectionOf(TaskItem::class)]
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}
}
