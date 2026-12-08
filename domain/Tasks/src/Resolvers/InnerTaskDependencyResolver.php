<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Models\TaskDependency;
use Illuminate\Support\Collection;

/**
 * The waits whose two tasks are both among these ids.
 *
 * @extends AbstractResolver<list<TaskDependency>>
 */
final class InnerTaskDependencyResolver extends AbstractResolver
{
    /**
     * @param  TaskDependencyResolver<Collection<int, TaskDependency>>  $dependencies
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(TaskDependencyResolver::BETWEEN, 'ids')]
        private readonly TaskDependencyResolver $dependencies,

    ) {}

    /**
     * The resolver of the waits between these tasks.
     *
     * @param  list<string>  $ids
     */
    public static function between(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<TaskDependency>
     */
    protected function resolveValue(): array
    {
        return array_values($this->dependencies->resolve()->all());
    }
}
