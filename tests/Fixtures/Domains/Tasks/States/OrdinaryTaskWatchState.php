<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks\States;

use App\States\Attributes\StateType;
use App\States\Contracts\Work\DurableState;
use App\States\Decisions\StateReplyDecision;
use Domain\Tasks\Events\TaskCancelled;
use Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskCancelled\RecordTaskCancelledCommand;

/**
 * Replaces the cancellation method with an ordinary override.
 */
#[StateType('tasks.ordinary_task_watch', schemaVersion: 1)]
final class OrdinaryTaskWatchState extends TaskWatchState implements DurableState
{
    public function onTaskCancelled(TaskCancelled $event): RecordTaskCancelledCommand|StateReplyDecision
    {
        return parent::onTaskCancelled($event);
    }
}
