<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Contracts\WorkTextSource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\TaskBriefSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskBriefSource::class)]
final class TaskBriefSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    private const string BRIEF = 'Build it as in /Users/ada/plans.';

    public function test_the_brief_somebody_else_wrote_counts_until_the_task_is_done(): void
    {
        $holder = $this->newActor();

        $this->actor();

        $task = $this->taskOf($holder);

        $this->assertSame([self::BRIEF], $this->briefsFor($holder));

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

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

    public function test_briefs_are_read_in_bounded_parts_with_only_the_needed_columns(): void
    {
        $holder = $this->newActor();

        $this->actor();

        $this->taskOf($holder);

        $source = $this->app->make(TaskBriefSource::class);

        $briefs = [];

        $queries = $this->queriesOn('tasks', function () use ($holder, $source, &$briefs): void {
            $briefs = $source->workTextsFor($holder->actorId());
        });

        $this->assertSame([self::BRIEF], $briefs);
        $this->assertCount(1, $queries);

        $this->assertStringContainsString(
            'select "id", "actor_id", "brief_actor_id", "brief" from "tasks"',
            $queries[0],
        );

        $this->assertStringContainsString('limit '.QueryLimit::RECORD_LIMIT, $queries[0]);
    }

    /**
     * A task of the holder that the actor of now makes.
     */
    private function taskOf(Actor $holder): TaskResource
    {
        $data = CreateTaskData::new(title: 'Build it', brief: self::BRIEF, holder: $holder->actorId());

        return $this->dispatch(new CreateTaskCommand($data));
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
