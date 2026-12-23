<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(EndQuietTerminalRun::class)]
final class EndQuietTerminalRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_quiet_chat_gets_time_to_come_back_and_goes_offline_once_its_terminal_is_gone(): void
    {
        $run = $this->startedChat();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->isOpen());

        $this->travel(TerminalChat::RETURN_MINUTES)->minutes();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->is_connected);
    }

    public function test_a_chat_that_signed_after_it_was_picked_goes_on(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
    }
}
