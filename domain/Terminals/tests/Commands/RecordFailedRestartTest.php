<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\RecordFailedRestart\RecordFailedRestartCommand;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordFailedRestartCommand::class)]
final class RecordFailedRestartTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_chat_keeps_why_its_terminal_did_not_come_back(): void
    {
        $chat = $this->chat();

        $this->recordEvents();

        $this->dispatch(new RecordFailedRestartCommand($chat->id, UpdateFailure::Refused));

        $failure = $this->app->make(TerminalUpdateLog::class)->failedRestartOf($chat->driver_run_id);

        $this->assertSame(UpdateFailure::Refused, $failure->get());
        $this->assertRaised(TerminalUpdateChanged::class);
    }

    /**
     * A chat whose terminal runs now.
     */
    private function chat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedChat()->id)->sole();
    }
}
