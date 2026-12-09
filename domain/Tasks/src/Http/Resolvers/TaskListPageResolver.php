<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PageScope;
use Domain\Tasks\Dtos\Support\TaskListPageSelection;
use Domain\Tasks\Dtos\Support\TaskListQuery;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of a list of tasks, with the list's total.
 *
 * @extends AbstractResolver<LengthAwarePaginator<int, Task>>
 */
final class TaskListPageResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<LengthAwarePaginator<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(TaskResolver::LISTED_BY, 'list', new PageScope('page'))]
        private readonly TaskResolver $tasks,

    ) {}

    /**
     * The resolver of this page of the list.
     */
    public static function of(TaskListQuery $list, RecordPage $page): self
    {
        $selection = new TaskListPageSelection($list, $page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return LengthAwarePaginator<int, Task>
     */
    protected function resolveValue(): LengthAwarePaginator
    {
        return $this->tasks->resolve();
    }
}
