<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\ShellCall;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Listeners\MarkProcessOfChat;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;

#[ListenerTest(MarkProcessOfChat::class)]
final class MarkProcessOfChatTest extends EngineTestCase
{
    use SeedsDockItems;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([DockRecordWhenReady::class]);
    }

    public function test_a_command_of_a_chat_run_is_marked_in_that_chat_with_its_program(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make test'));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => MarkRegistry::PROCESS,
            'preview' => 'make',
        ]);
    }

    public function test_a_command_of_a_program_the_chat_does_not_know_is_marked_with_a_plain_word(): void
    {
        $chatId = $this->dockChat();
        $run = $this->workInRun($this->current()->actor(), $chatId);

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'frobnicate --all'));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chatId,
            'mark_key' => MarkRegistry::PROCESS,
            'preview' => __('chat.mark_preview_filter.command'),
        ]);
    }

    public function test_a_command_of_a_run_whose_chat_is_gone_is_not_marked(): void
    {
        $run = $this->workInRun($this->actor(), (string) Str::ulid());

        $this->runShellCommand($run->id, ShellCall::requested('call-1', 'make'));

        $this->assertDatabaseMissing('chat_marks', ['mark_key' => MarkRegistry::PROCESS]);
    }
}
