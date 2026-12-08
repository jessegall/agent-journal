<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Collection;

/**
 * The status of each task among these ids, by id, oldest first; an id no task has is left out.
 *
 * @extends AbstractResolver<array<string, TaskStatus>>
 */
final class TaskStatusResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<Collection<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(TaskResolver::OLDEST_FIRST)]
        private readonly TaskResolver $tasks,

    ) {}

    /**
     * The resolver of the statuses of these tasks.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return array<string, TaskStatus>
     */
    protected function resolveValue(): array
    {
        return $this->tasks->resolve()->pluck('status', 'id')->all();
    }
}
