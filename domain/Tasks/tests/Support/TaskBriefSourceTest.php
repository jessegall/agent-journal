<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\WorkTextSource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskBriefSource;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TaskBriefSource::class)]
final class TaskBriefSourceTest extends EngineTestCase
{
    private const string BRIEF = 'Build it as in /Users/ada/plans.';

    public function test_the_brief_somebody_else_wrote_counts_until_the_task_is_done(): void
    {
        $holder = $this->newActor();
        $this->actor();
        $task = $this->taskOf($holder);

        $this->assertSame([self::BRIEF], $this->briefsFor($holder));

        Task::query()->whereKey($task->id)->update(['status' => TaskStatus::Completed]);

        $this->assertSame([], $this->briefsFor($holder));
    }

    public function test_a_brief_its_holder_wrote_does_not_count(): void
    {
        $holder = $this->newActor();
        $this->actor();
        $task = $this->taskOf($holder);

        $change = fn (string $brief): mixed => $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::new(brief: $brief)),
        );

        $this->asActor($holder, static fn (): mixed => $change('Read /Users/ada/letters.'));
        $this->assertSame([], $this->briefsFor($holder));

        $change('Read /Users/ada/notes.');
        $this->assertSame(['Read /Users/ada/notes.'], $this->briefsFor($holder));

        $this->asActor($holder, fn (): TaskResource => $this->taskOf($holder));
        $this->assertSame(['Read /Users/ada/notes.'], $this->briefsFor($holder));
    }

    /**
     * A task of the holder that the actor of now makes.
     */
    private function taskOf(Actor $holder): TaskResource
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Build it', brief: self::BRIEF)));

        Task::query()->whereKey($task->id)->update(['holder_actor_id' => $holder->actorId()]);

        return $task;
    }

    /**
     * What every domain wrote down for the agent, as the journal finds it.
     *
     * @param  Actor  $holder
     * @return list<string>
     */
    private function briefsFor(Actor $holder): array
    {
        $texts = [];

        foreach ($this->app->make(Journal::class)->extensions()->implementing(WorkTextSource::class)->make() as $source) {
            array_push($texts, ...$source->workTextsFor($holder->actorId()));
        }

        return $texts;
    }
}
