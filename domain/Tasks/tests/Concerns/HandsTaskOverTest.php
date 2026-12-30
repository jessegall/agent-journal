<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\GiveTaskToAgent\GiveTaskToAgentCommand;
use Domain\Tasks\Commands\MoveTasksOfProject\MoveTasksOfProjectCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandsTaskOver::class)]
#[RequiresOptionalDomain(CommentsDomain::class)]
final class HandsTaskOverTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsLinks;

    /**
     * @param  string  $way  how the task gets its new holder
     */
    #[TestWith(['taken'])]
    #[TestWith(['given'])]
    #[TestWith(['given to a child'])]
    #[TestWith(['returned'])]
    #[TestWith(['moved with its project'])]
    public function test_each_way_of_handing_over_tells_the_new_holder_of_the_comments_once(string $way): void
    {
        Queue::fake([StartWithNotice::class]);
        Bus::fake([TellWorkerOfComments::class]);
        $this->app->forgetInstance(CommandBus::class);

        $user = $this->actor();
        $giver = $this->agentActor();
        [$project] = $this->waitingProject($user);
        $isMoved = $way === 'moved with its project';
        $receiver = $isMoved ? $user : $this->agentOn($giver->accountId);

        $holder = $isMoved || $way === 'taken' ? 'anyone' : $giver->id;
        $place = $isMoved ? $project->id : 'none';
        $create = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', holder: $holder, project: $place));
        $taskId = $this->asActor($user, fn (): string => $this->dispatch($create)->id);
        $revision = Task::query()->findOrFail($taskId)->holder_revision;
        $toldBefore = Bus::dispatched(TellWorkerOfComments::class)->count();

        $by = $way === 'taken' ? $receiver : $user;
        $command = self::commandFor($way, $taskId, $project->id, $giver, $receiver);

        $this->asActor($by, fn () => $this->dispatch($command));

        $task = Task::query()->findOrFail($taskId);

        $this->assertTrue($task->isHeldBy($receiver));
        $this->assertSame($revision + 1, $task->holder_revision);

        Bus::assertDispatched(TellWorkerOfComments::class, $toldBefore + 1);
        Bus::assertDispatched(fn (TellWorkerOfComments $job): bool => $job->taskId === $taskId);
    }

    public function test_tasks_that_change_hands_together_tell_the_new_holder_of_their_comments_in_one_job(): void
    {
        Queue::fake([StartWithNotice::class]);
        Bus::fake([TellWorkersOfComments::class]);
        $this->app->forgetInstance(CommandBus::class);

        $user = $this->actor();
        $giver = $this->agentActor();
        $receiver = $this->agentOn($giver->accountId);
        $create = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', holder: $giver->id));
        $taskIds = $this->asActor($user, fn (): array => [
            $this->dispatch($create)->id,
            $this->dispatch($create)->id,
        ]);

        $this->dispatch(new ReturnTasksCommand($giver->actorId(), $receiver->actorId()));

        Bus::assertDispatchedTimes(TellWorkersOfComments::class, 1);
        Bus::assertDispatched(fn (TellWorkersOfComments $job): bool => $job->taskIds === $taskIds);
    }

    /**
     * The command that hands the task over in this way.
     */
    private static function commandFor(
        string $way,
        string $taskId,
        string $projectId,
        Actor $giver,
        Actor $receiver,
    ): Command {
        return match ($way) {
            'taken' => new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
            'given' => new AssignTaskCommand($taskId, AssignTaskData::new($receiver->id)),
            'given to a child' => new GiveTaskToAgentCommand($taskId, $receiver->actorId()),
            'returned' => new ReturnTasksCommand($giver->actorId(), $receiver->actorId()),
            'moved with its project' => new MoveTasksOfProjectCommand($projectId, 'none'),
        };
    }
}
