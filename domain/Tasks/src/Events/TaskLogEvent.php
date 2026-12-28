<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Tasks\Models\Task;

/**
 * Something was written in the log of a task, which only a page that shows that log has to know.
 */
#[PlacedIn(Task::class, 'taskId')]
interface TaskLogEvent extends TaskEvent {}
