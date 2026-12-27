<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseTasksCommand::class)]
final class ReleaseTasksTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_tasks_of_the_actor_are_for_anyone_again_and_those_of_others_stay(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$leaver, $other] = [$this->agentActor(), $this->agentActor()];
        $released = $this->newTask('Fix the socket', $leaver->id);
        $kept = $this->newTask('Fix the plug', $other->id);

        $this->dispatch(new ReleaseTasksCommand($leaver->actorId()));

        $this->assertTrue(Task::query()->findOrFail($released)->holder_actor_id->isEmpty());
        $this->assertTrue(Task::query()->findOrFail($kept)->isHeldBy($other));
    }

    /**
     * The id of a new task of who acts now, for the holder.
     */
    private function newTask(string $title, string $holder): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
