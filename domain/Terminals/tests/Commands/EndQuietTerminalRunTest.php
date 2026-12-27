<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndQuietTerminalRunCommand::class)]
final class EndQuietTerminalRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_chat_that_signed_after_it_was_picked_goes_on(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
    }
}
