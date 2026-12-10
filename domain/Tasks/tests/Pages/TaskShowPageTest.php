<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;
use Inertia\Testing\AssertableInertia;

#[Tests(TaskShowPage::class)]
final class TaskShowPageTest extends EngineTestCase
{
    public function test_the_task_shows_beside_the_list_with_its_log(): void
    {
        $task = $this->task();
        $this->domain(TasksDomain::class)->createLog($this->actor(), $task->id, new CreateTaskLogData('Started.'));

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tasks/Index')
            ->where('selectedKey', $task->id)
            ->where('target.title', 'Fix the socket')
            ->has('logs', 1)
            ->where('logs.0.text', 'Started.'));
    }

    public function test_an_unknown_task_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/tasks/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
