<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Listeners\OpenTasksWaitingForRecord;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenTasksWaitingForRecord::class)]
final class OpenTasksWaitingForRecordTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_a_task_opens_when_the_plan_it_waits_for_is_deleted(): void
    {
        $this->actor();

        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $plan = $this->plan();
        $taskId = $this->taskWaitingFor($plan->id);
        $otherId = $this->taskWaitingFor($this->plan()->id);

        $this->dispatch(new DeletePlanCommand($plan->id));

        $this->assertSame([TaskStatus::Open, TaskStatus::Blocked], [
            $this->statusOf($taskId),
            $this->statusOf($otherId),
        ]);
    }

    public function test_the_tasks_of_several_records_that_went_together_all_open(): void
    {
        $this->actor();

        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $planIds = [$this->plan()->id, $this->plan()->id];
        $taskIds = array_map($this->taskWaitingFor(...), $planIds);

        $this->app->make(Dispatcher::class)->dispatch(self::deletionOf($planIds));

        $this->assertSame([TaskStatus::Open, TaskStatus::Open], array_map($this->statusOf(...), $taskIds));
    }

    /**
     * A task that waits for the plan, by its id.
     */
    private function taskWaitingFor(string $planId): string
    {
        $task = $this->task();

        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Later.', ["plan:{$planId}"])));

        return $task->id;
    }

    /**
     * How the task stands now.
     */
    private function statusOf(string $taskId): TaskStatus
    {
        return Task::query()->findOrFail($taskId)->status;
    }

    /**
     * The event of a domain that deleted the plans together.
     *
     * @param  list<string>  $planIds
     * @return RecordsDeletedEvent
     */
    private static function deletionOf(array $planIds): RecordsDeletedEvent
    {
        return new readonly class($planIds) implements RecordsDeletedEvent
        {
            /**
             * @param  list<string>  $planIds
             */
            public function __construct(private array $planIds) {}

            /**
             * {@inheritDoc}
             */
            #[Override]
            public function deletedRecords(): array
            {
                return array_map(RecordReference::to(Plan::class, ?), $this->planIds);
            }
        };
    }
}
