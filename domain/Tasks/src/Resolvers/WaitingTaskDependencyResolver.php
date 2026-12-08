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
 * The waits of these waiting tasks.
 *
 * @extends AbstractResolver<Collection<int, TaskDependency>>
 */
final class WaitingTaskDependencyResolver extends AbstractResolver
{
    /**
     * @param  TaskDependencyResolver<Collection<int, TaskDependency>>  $dependencies
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(TaskDependencyResolver::OF_DEPENDENTS, 'ids')]
        private readonly TaskDependencyResolver $dependencies,

    ) {}

    /**
     * The resolver of the waits of these tasks.
     *
     * @param  list<string>  $ids
     */
    public static function of(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, TaskDependency>
     */
    protected function resolveValue(): Collection
    {
        return $this->dependencies->resolve();
    }
}
