<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\NoteOwnFlags\NoteOwnFlagsCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteOwnFlagsCommand::class)]
final class NoteOwnFlagsTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_chat_keeps_that_it_was_started_with_flags_of_its_own(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $this->assertFalse($chat->has_own_flags);

        $this->dispatch(new NoteOwnFlagsCommand($chat->id));

        $this->assertTrue($chat->fresh()->has_own_flags);
    }
}
