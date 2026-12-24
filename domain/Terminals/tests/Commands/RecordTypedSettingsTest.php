<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordTypedSettingsCommand::class)]
final class RecordTypedSettingsTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_chat_keeps_what_was_typed_until_nothing_is_left(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $this->dispatch(new RecordTypedSettingsCommand($chat->id, new Some('opus'), new Some('high')));

        $this->assertSame('opus', $chat->refresh()->typed_model->get());
        $this->assertSame('high', $chat->typed_effort->get());

        $this->dispatch(new RecordTypedSettingsCommand($chat->id, new Some('opus')));

        $this->assertSame('opus', $chat->refresh()->typed_model->get());
        $this->assertTrue($chat->typed_effort->isEmpty());

        $this->dispatch(new RecordTypedSettingsCommand($chat->id));

        $this->assertTrue($chat->refresh()->typed_model->isEmpty());
    }
}
