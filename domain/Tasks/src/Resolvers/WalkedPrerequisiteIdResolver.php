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
 * The ids of the tasks these tasks wait on, each once, as many as one step of a walk up the waits reads.
 *
 * @extends AbstractResolver<list<string>>
 */
final class WalkedPrerequisiteIdResolver extends AbstractResolver
{
    /**
     * @param  TaskDependencyResolver<Collection<int, TaskDependency>>  $dependencies
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(TaskDependencyResolver::WALKED_FROM, 'ids')]
        private readonly TaskDependencyResolver $dependencies,

    ) {}

    /**
     * The resolver of the tasks these tasks wait on.
     *
     * @param  list<string>  $ids
     */
    public static function from(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        return array_values($this->dependencies->resolve()->pluck('prerequisite_task_id')->all());
    }
}
