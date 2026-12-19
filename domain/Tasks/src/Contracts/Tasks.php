<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Tasks\TaskFilters;
use Domain\Tasks\TasksApi;
use Illuminate\Container\Attributes\Bind;

/**
 * The tasks as other domains look them up.
 *
 * @extends ResourceApi<TaskContract, TaskFilters>
 */
#[Bind(TasksApi::class)]
interface Tasks extends ResourceApi {}
