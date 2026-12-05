<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Http\Requests\TaskRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The place in a task's brief the page's address names; one that names no place is not found.
 *
 * @extends Resolver<TaskBriefLocation>
 */
final class TaskBriefLocationResolver extends Resolver
{
    public function __construct(private readonly TaskRequest $request) {}

    public function resolve(): TaskBriefLocation
    {
        try {
            return $this->request->excerpt();
        } catch (TaskLocationUnavailable $unavailable) {
            throw new NotFoundHttpException(previous: $unavailable);
        }
    }
}
