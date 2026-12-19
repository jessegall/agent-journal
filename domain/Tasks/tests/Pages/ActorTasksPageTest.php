<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Resources\TaskResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(ActorTasksPage::class)]
final class ActorTasksPageTest extends EngineTestCase
{
    public function test_the_page_lists_only_the_tasks_of_the_actor_its_route_names(): void
    {
        $owner = $this->actor();
        $assignedTask = $this->taskOf($owner);

        $this->taskOf($this->actor());

        $this->get("/tasks/actors/{$owner->actorId()}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->has('results.items', 1)
            ->where('results.items.0.key', $assignedTask->id));
    }

    private function taskOf(Actor $actor): TaskResource
    {
        return $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
            ),
        );
    }
}
