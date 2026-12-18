<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\EndTerminalChatController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(EndTerminalChatController::class)]
final class EndTerminalChatControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-program-in-the-terminal';

    public function test_closing_the_program_ends_its_run_and_shows_the_chat_offline_also_when_closed_twice(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();
        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->is_connected);

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertUnauthorized();
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.end'))->assertUnauthorized();
    }
}
