<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Http\Requests\TasksRequest;

/**
 * The filters the Tasks page was asked with.
 *
 * @extends Resolver<TaskFiltersData>
 */
final class TaskFiltersResolver extends Resolver
{
    public function __construct(private readonly TasksRequest $request) {}

    public function resolve(): TaskFiltersData
    {
        return $this->request->filters();
    }
}
