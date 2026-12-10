<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Http\Controllers\CreateTaskController;
use Domain\Tasks\Models\Task;

#[Tests(CreateTaskController::class)]
final class CreateTaskControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_task_and_goes_back(): void
    {
        $this->actor();

        $response = $this->from('/tasks')->post('/tasks', ['title' => 'x', 'brief' => 'y']);

        $created = Task::query()->firstOrFail()->asResource();
        $response->assertRedirect('/tasks')->assertInertiaFlash('notice', $created->createdNotice());

        $this->assertDatabaseHas('tasks', ['title' => 'x', 'brief' => 'y']);
    }

    public function test_a_bad_post_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from('/tasks')->post('/tasks', [])->assertRedirect('/tasks')->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }
}
