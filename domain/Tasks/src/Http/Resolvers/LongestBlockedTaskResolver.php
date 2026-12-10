<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Support\Collection;

/**
 * The tasks blocked longest, as many as the home page shows.
 *
 * @extends AbstractResolver<Collection<int, Task>>
 */
final class LongestBlockedTaskResolver extends AbstractResolver
{
    /**
     * @param  TaskResolver<Collection<int, Task>>  $tasks
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(TaskResolver::BLOCKED_SHOWN)]
        private readonly TaskResolver $tasks,

    ) {}

    /**
     * The resolver of the tasks blocked longest.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return Collection<int, Task>
     */
    protected function resolveValue(): Collection
    {
        return $this->tasks->resolve();
    }
}
