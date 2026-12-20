<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\RenewTerminalChatConnection\RenewTerminalChatConnectionCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RenewTerminalChatConnectionCommand::class)]
final class RenewTerminalChatConnectionTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_sign_keeps_the_chat_connected_for_the_quiet_minutes_from_now(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->travel(1)->minutes();

        $this->dispatch(new RenewTerminalChatConnectionCommand($chat->id));

        $renewed = $chat->fresh();

        $this->assertTrue($renewed->is_connected);

        $this->assertEquals(
            now()->addMinutes(TerminalChat::QUIET_MINUTES)->getTimestamp(),
            $renewed->connected_until->getTimestamp(),
        );
    }
}
