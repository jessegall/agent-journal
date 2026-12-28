<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Tasks\Models\Task;

/**
 * Something changed in a task itself, so also in a list it stands in. What is written in its log changes no list.
 */
#[PlacedIn(Task::class, 'taskId')]
interface TaskRecordEvent extends TaskEvent {}
