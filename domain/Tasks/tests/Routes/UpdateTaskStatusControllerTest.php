<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Controllers\UpdateTaskStatusController;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;

#[Tests(UpdateTaskStatusController::class)]
final class UpdateTaskStatusControllerTest extends EngineTestCase
{
    public function test_a_post_starts_the_task_and_goes_back(): void
    {
        $task = $this->task();

        $response = $this->from("/tasks/{$task->id}")->post("/tasks/{$task->id}/status", ['status' => 'started']);

        $started = Task::query()->findOrFail($task->id)->asResource();
        $response->assertRedirect("/tasks/{$task->id}")->assertInertiaFlash('notice', $started->statusNotice());
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'started']);
    }

    public function test_a_post_ends_the_task_with_its_outcome(): void
    {
        $task = $this->task();

        $this->post("/tasks/{$task->id}/status", ['status' => 'cancelled', 'outcome' => 'Unneeded.']);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'cancelled', 'outcome' => 'Unneeded.']);
    }

    public function test_ending_a_task_without_an_outcome_comes_back_with_errors(): void
    {
        $task = $this->task();
        $this->withExceptionHandling();

        $this->from("/tasks/{$task->id}")->post("/tasks/{$task->id}/status", ['status' => 'completed'])
            ->assertSessionHasErrors('outcome');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'open']);
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksStore::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
