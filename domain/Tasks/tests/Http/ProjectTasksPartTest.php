<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Http;

use App\Http\Live\LiveGroup;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Http\Extensions\ProjectTasksPart;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectTasksPart::class)]
final class ProjectTasksPartTest extends EngineTestCase
{
    public function test_the_page_of_a_project_follows_only_the_tasks_that_stand_in_it_or_leave_it(): void
    {
        $this->actor();

        $atlas = $this->project('Atlas');
        $harbour = $this->project('Harbour');

        [$ofAtlas] = $this->app->make(ProjectTasksPart::class)->reloadEvents($atlas);
        [$ofHarbour] = $this->app->make(ProjectTasksPart::class)->reloadEvents($harbour);

        $this->recordEvents();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Paint the fence', project: $atlas)));

        $this->assertRaised(TaskCreated::class, static fn (TaskCreated $event): bool => self::isSentTo($event, $ofAtlas)
            && ! self::isSentTo($event, $ofHarbour));

        $this->dispatch(new MoveTaskCommand($task->id, MoveTaskData::new($harbour)));

        $this->assertRaised(TaskUpdated::class, static fn (TaskUpdated $event): bool => self::isSentTo($event, $ofAtlas)
            && self::isSentTo($event, $ofHarbour));
    }

    /**
     * Whether a page that listens for the name gets the event.
     */
    private static function isSentTo(TaskCreated|TaskUpdated $event, string $name): bool
    {
        return in_array(ltrim($name, '.'), LiveGroup::broadcastNamesOf($event), true);
    }

    /**
     * The id of a new project.
     */
    private function project(string $name): string
    {
        return $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: $name)))->id;
    }
}
