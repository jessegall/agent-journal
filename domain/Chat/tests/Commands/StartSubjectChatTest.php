<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\StartSubjectChat\StartSubjectChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\Queue;

#[CommandTest(StartSubjectChatCommand::class)]
final class StartSubjectChatTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_two_chats_share_the_hidden_profile_and_each_agent_reads_the_subject(): void
    {
        Queue::fake();

        $this->actor();

        $accountId = $this->codexAccount('Work');
        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from(['title' => 'Fix', 'brief' => 'It drops.']));

        $this->dispatch($this->commandFor($task->id, $accountId));

        $chat = $this->dispatch($this->commandFor($task->id, $accountId));

        $message = $this->domain(InboxesApi::class)->findOrFail($chat->id)->messages()->sole();
        $read = $this->app->make(MessageTextWriter::class)->textOf($message);

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseCount('agent_profiles', 2);
        $this->assertStringContainsString($task->id, $read);
        $this->assertStringContainsString($task->title, $read);
    }

    private function commandFor(string $taskId, string $accountId): StartSubjectChatCommand
    {
        $chat = CreateChatData::from(['label' => 'Review', 'model' => 'gpt-6-luna', 'effort' => 'low']);
        $message = CreateMessageData::from(['body' => 'Hello']);

        return new StartSubjectChatCommand(
            $accountId,
            RecordReference::to(Task::class, $taskId),
            'chat.test-profile',
            CreateProfileData::from(['name' => 'Helper', 'program' => 'codex', 'model' => 'gpt-6-luna', 'brief' => 'Help.']),
            $chat,
            $message,
        );
    }
}
