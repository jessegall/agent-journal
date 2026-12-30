<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Tasks\Models\Task;

/**
 * Something happened to a task or its log, or to several tasks at once.
 */
#[PlacedIn(Task::class, 'taskId')]
#[PlacedIn(Task::class, 'taskIds')]
#[PlacedIn(property: 'holderId', type: 'actor')]
#[PlacedIn(property: 'writerId', type: 'actor')]
#[PlacedIn(property: 'previousHolderId', type: 'actor')]
interface TaskEvent extends BusMessage {}
