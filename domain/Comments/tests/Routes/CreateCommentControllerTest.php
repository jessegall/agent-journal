<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Comments\CommentsStore;
use Domain\Comments\Data\CreateCommentData;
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

    public function test_a_reply_answers_its_comment_on_the_same_record(): void
    {
        $task = $this->domain(TasksStore::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
        $record = "task:{$task->id}";
        $first = $this->domain(CommentsStore::class)->create($this->actor(), new CreateCommentData('Seen it.', $record));

        $this->post("/comments?record={$record}&answersCommentId={$first->id}", ['text' => 'Fixed.']);

        $this->assertDatabaseHas('comments', ['text' => 'Fixed.', 'record' => $record, 'answers_comment_id' => $first->id]);
        $this->get("/tasks/{$task->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines.1.note', fn (string $note) => str_contains($note, (string) $first->number)));
    }
}
