<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\Http\CommentsReaderAddition;
use Domain\Comments\Http\Controllers\CreateCommentController;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksStore;
use Inertia\Testing\AssertableInertia;

#[Tests(CreateCommentController::class)]
final class CreateCommentControllerTest extends EngineTestCase
{
    public function test_a_post_comments_on_the_record_and_its_reader_shows_it(): void
    {
        $task = $this->domain(TasksStore::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));

        $this->from("/tasks/{$task->id}")->post("/comments?record=task:{$task->id}", ['text' => 'Seen it.'])
            ->assertRedirect("/tasks/{$task->id}");

        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.secondaryActions.1.label', CommentsReaderAddition::COMMENT)
            ->where('reader.sections.1.title', 'Comments')
            ->where('reader.sections.1.lines.0.text', 'Seen it.'));
    }
}
