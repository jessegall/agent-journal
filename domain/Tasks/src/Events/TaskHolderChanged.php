<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Options\Option;

/**
 * A task went from one holder to another, or to or from nobody.
 */
final readonly class TaskHolderChanged implements TaskRecordEvent
{
    /**
     * @param  string  $taskId
     * @param  Option<string>  $previousHolderId  the actor that had the task; none for a task of nobody
     */
    public function __construct(public string $taskId, public Option $previousHolderId) {}
}
