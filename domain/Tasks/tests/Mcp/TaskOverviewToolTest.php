<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskOverviewTool::class)]
final class TaskOverviewToolTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsOutsiders;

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

    public function test_a_message_from_outside_this_journal_says_so(): void
    {
        $user = $this->actor();
        $outsider = $this->outsider($user->name());
        $inbox = $this->sharedInbox($outsider, $user);
        $inboxes = $this->domain(InboxesApi::class);
        $message = $this->asActor($outsider, static fn () => $inboxes->send($inbox->id, 'Publish it'));
        $task = $this->task([$message->id]);

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertHasNoErrors()
            ->assertSee(['Publish it', '"outside":']);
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
