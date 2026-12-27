<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskPriority;
use Domain\Tasks\Http\Menus\TaskPriorityMenu;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskPriorityMenu::class)]
final class TaskPriorityMenuTest extends EngineTestCase
{
    public function test_a_task_offers_every_priority_each_giving_it_that_one(): void
    {
        $actor = $this->actor();
        $data = CreateTaskData::new(title: 'Outage', priority: TaskPriority::High->value);
        $task = $this->dispatch(new CreateTaskCommand($data));

        $choices = $this->open($task->id, $actor)->get()->toArray()['setting']['choices'];

        $this->assertSame([40, 30, 20, 10], array_column($choices, 'level'));
        $this->assertSame([false, true, false, false], array_column($choices, 'isCurrent'));

        $this->post($choices[0]['action']['href']);

        $this->assertSame(TaskPriority::Critical->value, Task::query()->findOrFail($task->id)->priority);
    }

    public function test_a_task_that_is_gone_has_no_menu(): void
    {
        $this->assertTrue($this->open((string) Str::ulid(), $this->actor())->isEmpty());
    }

    /**
     * The menu of the task's priority, as the actor opens it.
     *
     * @param  string  $taskId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $taskId, Actor $actor): Option
    {
        $request = MenuRequest::of(TaskPriorityMenu::KEY, $taskId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
