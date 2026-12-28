<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Listeners;

use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Listeners\HandTasksOfPlanOver;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HandTasksOfPlanOver::class)]
final class HandTasksOfPlanOverTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_open_tasks_of_the_giver_go_along_with_the_plan(): void
    {
        [$giver, $receiver, $helper] = [$this->agentActor(), $this->agentActor(), $this->agentActor()];

        $this->asActor($giver, function () use ($giver, $receiver, $helper): void {
            $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
            $build = CreatePhaseData::new(title: 'Build', goal: 'It runs.');
            $phase = $this->dispatch(new CreatePhaseCommand($plan->id, $build));
            $own = $this->taskIn($plan->id, $phase->id, $giver->actorId());
            $ended = $this->taskIn($plan->id, $phase->id, $giver->actorId());
            $ofHelper = $this->taskIn($plan->id, $phase->id, $helper->actorId());
            $this->dispatch(
                new UpdateTaskCommand($ended, UpdateTaskData::new(status: TaskStatus::Cancelled, outcome: 'Not now.')),
            );

            $this->dispatch(new TransferRecordCommand("plan:{$plan->id}", $receiver->actorId()));

            $this->assertSame($receiver->actorId(), Plan::query()->whereKey($plan->id)->sole()->actor_id);
            $this->assertSame($receiver->actorId(), $this->holderOf($own));
            $this->assertSame($giver->actorId(), $this->holderOf($ended));
            $this->assertSame(TaskStatus::Cancelled, Task::query()->whereKey($ended)->sole()->status);
            $this->assertSame($helper->actorId(), $this->holderOf($ofHelper));
        });
    }

    /**
     * The id of a new task in the phase that the actor has.
     */
    private function taskIn(string $planId, string $phaseId, string $holderId): string
    {
        $data = CreateTaskData::new(title: 'Write it', brief: 'The code.', holder: $holderId);
        $task = $this->dispatch(new CreateTaskCommand($data));

        $this->dispatch(new AddPhaseTaskCommand($planId, $phaseId, $task->id));

        return $task->id;
    }

    /**
     * Who has the task now.
     */
    private function holderOf(string $taskId): string
    {
        return Task::query()->whereKey($taskId)->sole()->holder_actor_id->get();
    }
}
