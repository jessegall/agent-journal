<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\OpenTaskSource;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenTaskSource::class)]
final class OpenTaskSourceTest extends EngineTestCase
{
    public function test_only_the_holder_of_a_task_that_is_not_done_has_open_work(): void
    {
        $holderId = $this->newActor()->actorId();
        $otherId = $this->newActor()->actorId();
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read the routes')));

        Task::query()->whereKey($task->id)->update(['holder_actor_id' => $holderId]);

        $source = new OpenTaskSource();

        $this->assertSame([$holderId], $source->actorIdsWithOpenWork([$holderId, $otherId]));

        Task::query()->whereKey($task->id)->update(['status' => TaskStatus::Completed]);
        $this->assertSame([], $source->actorIdsWithOpenWork([$holderId, $otherId]));
    }
}
