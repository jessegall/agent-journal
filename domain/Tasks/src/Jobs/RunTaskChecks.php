<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Commands\NoteTaskCheck\NoteTaskCheckCommand;
use Domain\Tasks\Contracts\TaskCheck;
use Domain\Tasks\Dto\TaskCheckOutcome;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;

/**
 * Runs the commands blocked tasks wait on, those looked at longest ago first; nothing while no task waits on one.
 */
#[RunEvery(5)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class RunTaskChecks implements BusMessage, ShouldQueue
{
    /**
     * The queue for work that takes long, as a command may.
     */
    public string $connection = 'long';

    private const int BATCH_SIZE = 10;

    /**
     * Meets each wait whose command passes.
     */
    public function handle(Journal $journal, ActorResolver $actors, CommandBus $commands): void
    {
        $waits = Task::query()->awaiting(TaskWaitTypes::CHECK)->with('waits')->get()
            ->flatMap(static fn (Task $task): Collection => $task->unmetWaits()->where('type', TaskWaitTypes::CHECK))
            ->sortBy('updated_at')
            ->take(self::BATCH_SIZE);

        foreach ($waits as $wait) {
            $wait->touch();

            foreach ($journal->extensions()->implementing(TaskCheck::class)->make() as $check) {
                $command = $wait->value->getOrThrow(TaskRefused::noCheckFolder());
                $projectId = $wait->root->project_id;
                $actor = $actors->actorOf($wait->actor_id);

                $outcome = rescue(
                    static fn (): TaskCheckOutcome => $check->run($actor, $command, $projectId),
                    static fn (): TaskCheckOutcome => new TaskCheckOutcome(
                        false,
                        new Some(__('tasks.refused.no_check_folder')),
                    ),
                );

                $commands->dispatch(new NoteTaskCheckCommand($wait->root->id, $wait->id, problem: $outcome->problem));

                if ($outcome->isPassing) {
                    $line = __('tasks.waits.check_passed');

                    $commands->dispatch(new MeetTaskWaitsCommand(TaskWaitTypes::CHECK, $wait->subject_id, $line));
                }
            }
        }
    }
}
