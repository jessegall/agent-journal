<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\Support;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Tasks\Models\Task;

// ----------[ Resolver Scopes ]----------

#[Scoped(Task::class, new IdScope('taskId'))]

abstract readonly class TaskTargetHandler extends TaskCommandHandler {}
