<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;
use Domain\Tasks\Models\Task;

/**
 * Something changed in a task itself, so also in a list it stands in. What is written in its log changes no list.
 */
#[PlacedIn(Task::class, 'taskId')]
#[PlacedIn(Task::class, 'taskIds')]
#[PlacedIn(Project::class, 'projectIds')]
interface TaskRecordEvent extends TaskEvent {}
