<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskMentionLinker::class)]
final class TaskMentionLinkerTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The migration that turns the links made the other way round before.
     */
    private const string MIGRATION = 'domain/Tasks/database/migrations/2027_01_03_120000_turn_the_links_of_chats_a_new_task_names.php';

    public function test_a_chat_a_task_names_is_linked_to_it_but_is_not_about_it(): void
    {
        $chat = $this->chat();
        $task = $this->taskThat('Report to Harbour planning.');

        $links = $this->app->make(LinkReader::class);

        $this->assertSame([], $links->subjectsOf($chat));
        $this->assertTrue($links->isLinked($chat, $task));
    }

    public function test_only_words_the_task_did_not_have_yet_are_searched_for_names(): void
    {
        $this->chat();

        $task = $this->taskThat('Report to Harbour planning.');

        Queue::fake([TaskMentionLinker::class]);

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Started)));

        Queue::assertNothingPushed();

        $done = UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Reported.');

        $this->dispatch(new UpdateTaskCommand($task->id, $done));

        Queue::assertPushedTimes(TaskMentionLinker::class, 1);
        Queue::assertPushed(static fn (TaskMentionLinker $job): bool => $job->texts === ['Reported.']);
    }

    public function test_the_links_made_before_are_turned_and_a_chat_opened_about_a_task_stays_about_it(): void
    {
        $chat = $this->chat();
        $named = $this->taskThat('Report when it is done.');

        $this->dispatch(new CreateLinkCommand($chat->toText(), $named->toText()));

        $discussed = $this->taskThat('Paint the harbour wall.');

        $this->travel(1)->minutes();
        $this->dispatch(new CreateLinkCommand($chat->toText(), $discussed->toText()));

        $migration = require base_path(self::MIGRATION);

        $migration->up();

        $links = $this->app->make(LinkReader::class);

        $this->assertEquals([$discussed], $links->subjectsOf($chat));
        $this->assertTrue($links->isLinked($chat, $named));
    }

    /**
     * A chat of a new actor, who acts from then on.
     */
    private function chat(): RecordReference
    {
        $inbox = $this->openInbox('Harbour planning', [$this->actor()]);

        return RecordReference::to(Inbox::class, $inbox->id);
    }

    /**
     * A new task with the brief.
     */
    private function taskThat(string $brief): RecordReference
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Work', brief: $brief)));

        return RecordReference::to(Task::class, $task->id);
    }
}
