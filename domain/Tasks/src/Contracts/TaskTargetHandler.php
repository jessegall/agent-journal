<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Tasks\Models\Task;

/**
 * A task handler that acts on the one task its command names: the task it reads is limited to that one.
 */
#[Scoped(Task::class, new IdScope('taskId'))]
interface TaskTargetHandler {}
