<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(EndQuietTerminalRun::class)]
final class EndQuietTerminalRunTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_chat_without_a_sign_for_a_while_goes_offline_and_a_signing_one_stays(): void
    {
        $run = $this->startedChat();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);

        $this->travel(TerminalChat::QUIET_MINUTES + 1)->minutes();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->is_connected);
    }
}
