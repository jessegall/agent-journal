<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Listeners\DockProcessOfChat;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\Queue;

#[ListenerTest(DockProcessOfChat::class)]
final class DockProcessOfChatTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_command_of_a_run_in_a_chat_is_offered_to_that_chats_dock(): void
    {
        Queue::fake();

        $chatId = $this->workingChat();

        $this->commandIn($chatId, 'call-1');

        Queue::assertPushed(DockRecordWhenReady::class, 1);
    }

    public function test_a_command_of_a_run_without_a_chat_is_not_offered(): void
    {
        Queue::fake();

        $run = $this->workInRun($this->actor(), $this->taskRecord());

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        Queue::assertNotPushed(DockRecordWhenReady::class);
    }

    public function test_a_named_process_an_agent_started_in_a_chat_docks_its_card_there(): void
    {
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('canStartFor')->andReturnTrue();

        $chatId = $this->workingChat();

        $data = CreateBackgroundProcessData::from(['name' => 'Count to 30', 'command' => 'sleep 30']);

        $this->dispatch(new CreateBackgroundProcessCommand($data));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}
