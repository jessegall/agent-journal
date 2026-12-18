<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\SignTerminalChatController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(SignTerminalChatController::class)]
final class SignTerminalChatControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-program-in-the-terminal';

    public function test_a_sign_of_the_program_keeps_its_chat_connected(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->withToken(self::TOKEN)->post(route('terminals.sign'))->assertNoContent();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->assertTrue($chat->connected_until->isFuture());
    }

    public function test_a_sign_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.sign'))->assertUnauthorized();
    }
}
