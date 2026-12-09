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
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\Support\FinishedTaskWindow;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * How many tasks were finished since a moment, read as the total of a one-task page.
 *
 * @extends AbstractResolver<int>
 */
final class FinishedTaskCountResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<LengthAwarePaginator<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Paged, Scoped(TaskResolver::FINISHED_SINCE, new PageScope('page'))]
        private readonly TaskResolver $tasks,

    ) {}

    /**
     * The resolver of the count of tasks finished since the moment.
     */
    public static function since(CarbonImmutable $since): self
    {
        $page = new RecordPage(1, 1);
        $window = new FinishedTaskWindow($since, $page);
        $context = ResolverContext::of(['page' => $window]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): int
    {
        return $this->tasks->resolve()->total();
    }
}
