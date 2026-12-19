<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Tasks;
use Domain\Tasks\TaskFilters;
use Illuminate\Container\Attributes\Bind;

/**
 * The tasks as other domains look them up.
 *
 * @extends ResourceApi<TaskContract, TaskFilters>
 */
#[Bind(Tasks\TasksApi::class)]
interface TasksApi extends ResourceApi {}
