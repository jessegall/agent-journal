<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(TasksIndexPage::class)]
final class TasksIndexPageTest extends EngineTestCase
{
    public function test_the_tasks_show_newest_number_first(): void
    {
        $this->task();
        $newest = $this->task();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tasks/Index')
            ->where('frame.title', 'Tasks')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.line', 'open'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
