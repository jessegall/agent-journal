<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Resolvers\Actors\ActorNameResolver;
use Domain\Tasks\Data\TaskDependenciesData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Support\TaskDependencySource;
use Illuminate\Container\Attributes\Scoped;

/**
 * A task's waits both ways, each with the other task's label and who skipped it.
 *
 * @extends PageDataResolver<TaskDependenciesData>
 */
#[Scoped]
final class TaskDependenciesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskDependencySource $waits,
    ) {}

    protected function resolveValue(): TaskDependenciesData
    {
        $relationship = $this->waits->waitsOf($this->request->targetId());

        return TaskDependenciesData::ofWaits($relationship, ActorNameResolver::of($relationship->skippedBy())->resolve());
    }
}
