<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Http\Requests\TaskRequest;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The place in a task's brief the page's address names; one that names no place is not found.
 *
 * @extends PageDataResolver<TaskBriefLocation>
 */
#[Scoped]
final class TaskBriefLocationDataResolver extends PageDataResolver
{
    public function __construct(private readonly TaskRequest $request) {}

    protected function resolveValue(): TaskBriefLocation
    {
        try {
            return $this->request->excerpt();
        } catch (TaskLocationUnavailable $unavailable) {
            throw new NotFoundHttpException(previous: $unavailable);
        }
    }
}
