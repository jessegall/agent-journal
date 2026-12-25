<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(TaskOverviewTool::class)]
final class TaskOverviewToolTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * A message longer than the pages show of one.
     */
    private const string LONG_MESSAGE = 'The socket drops after a minute. ';

    public function test_a_task_comes_with_its_brief_every_log_line_and_the_next_step(): void
    {
        $this->actor();
        $task = $this->task();

        foreach (range(1, 12) as $line) {
            $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new("Step {$line}.")));
        }

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertHasNoErrors()
            ->assertSee(['It drops.', 'Step 1.', 'Step 12.', __('tasks.mcp.tools.overview.next.open')]);
    }

    public function test_its_messages_come_whole_and_only_to_an_actor_of_their_chat(): void
    {
        $body = str_repeat(self::LONG_MESSAGE, 20).'The end.';
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $inboxes->send($chat->id, $body);
        $task = $this->task([$message->id]);

        JournalServer::tool(
            TaskOverviewTool::class,
            ['task' => $task->id],
        )->assertSee([$body, "message:{$message->id}"]);

        $this->asActor(
            $this->newActor(),
            static fn () => JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
                ->assertHasNoErrors()
                ->assertDontSee('The end.'),
        );
    }

    public function test_its_comments_come_whole_with_their_answers(): void
    {
        $this->actor();
        $task = $this->task();
        $comment = $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new('Keep the old port.', "task:{$task->id}"),
        ));

        $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new('It stays.', "task:{$task->id}"),
            new Some($comment->id),
        ));

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertSee(['Keep the old port.', '"answers":[{', 'It stays.']);
    }

    public function test_starting_a_task_gives_its_overview_and_another_change_does_not(): void
    {
        $this->actor();
        $task = $this->task();

        $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new('The port is known.')));

        JournalServer::tool(UpdateTaskTool::class, ['task' => $task->id, 'priority' => 30])
            ->assertHasNoErrors()
            ->assertDontSee('The port is known.');

        JournalServer::tool(UpdateTaskTool::class, ['task' => $task->id, 'status' => 'started'])
            ->assertHasNoErrors()
            ->assertSee(['The port is known.', '"status":"started"']);
    }

    /**
     * An open task that comes from the messages.
     *
     * @param  list<string>  $messageIds
     */
    private function task(array $messageIds = []): TaskResource
    {
        return $this->dispatch(new CreateTaskCommand(
            CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.', messages: $messageIds),
        ));
    }
}
