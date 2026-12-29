<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Tasks\Commands\EndTaskCheck\EndTaskCheckCommand;
use Domain\Tasks\Commands\NoteTaskCheck\NoteTaskCheckCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\ApprovedTaskChecks;
use Domain\Tasks\Support\Waits\TaskWaitTypes;

/**
 * Keeps what a task says of its approved check as it is now, and ends one that was deleted.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class FollowTaskCheck
{
    public function __construct(
        private AutomationApi $automations,
        private ApprovedTaskChecks $checks,
        private CommandBus $commands,
    ) {}

    public function handle(AutomationUpdated|AutomationDeleted $event): void
    {
        $tasks = Task::query()->awaiting(TaskWaitTypes::APPROVED_CHECK, $event->automationId)->with('waits')->get();

        foreach ($tasks as $task) {
            $waits = $task->unmetWaits()
                ->where('type', TaskWaitTypes::APPROVED_CHECK)
                ->where('subject_id', $event->automationId);

            foreach ($waits as $wait) {
                $automation = $this->automations->findById($event->automationId);

                if ($automation->isEmpty()) {
                    $reason = __('tasks.waits.approval.ended_removed');

                    $this->commands->dispatch(new EndTaskCheckCommand($task->id, $wait->id, $reason));

                    continue;
                }

                foreach ($automation as $found) {
                    $problem = new Some($this->checks->lineOf($found));
                    $needsUser = ! $found->permitsWork;

                    $this->commands->dispatch(new NoteTaskCheckCommand($task->id, $wait->id, $needsUser, $problem));
                }
            }
        }
    }
}
