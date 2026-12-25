<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\RecordTerminalUpdate\RecordTerminalUpdateCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordTerminalUpdateCommand::class)]
final class RecordTerminalUpdateTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_chat_shows_a_terminal_again_only_once_it_stands_differently(): void
    {
        $chat = $this->chat();
        $behind = new TerminalUpdateData(needsUpdate: true, needsRestart: false, canAsk: true);

        $this->recordEvents();

        $this->dispatch(new RecordTerminalUpdateCommand($chat->id, $behind));
        $this->dispatch(new RecordTerminalUpdateCommand($chat->id, $behind));

        $this->assertRaisedTimes(TerminalUpdateChanged::class, 1);
        $this->assertTrue($this->app->make(TerminalUpdateLog::class)->holds($chat->driver_run_id, $behind));
    }

    /**
     * A chat whose terminal runs now.
     */
    private function chat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedChat()->id)->sole();
    }
}
