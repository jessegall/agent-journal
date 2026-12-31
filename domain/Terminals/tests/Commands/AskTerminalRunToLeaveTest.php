<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\AskTerminalRunToLeave\AskTerminalRunToLeaveCommand;
use Domain\Terminals\Support\WantedStarts;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AskTerminalRunToLeaveCommand::class)]
final class AskTerminalRunToLeaveTest extends EngineTestCase
{
    use TakesStarts;

    public function test_a_terminal_that_asks_for_a_running_chat_waits_until_its_program_ended(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();

        $asking = ['machine' => 'laptop'];
        $continue = '/terminal/chats/'.strtolower($chat->id).'/continue';

        $this->withToken($key)->postJson($continue, $asking)->assertAccepted()->assertJsonPath('leaving', true);

        $running = $chat->fresh();

        $this->assertTrue($running->is_wanted_back);
        $this->assertTrue($this->app->make(WantedStarts::class)->isAskedToLeave($running->driver_run_id));
        $this->assertFalse(DriverRun::query()->findOrFail($running->driver_run_id)->is_stop_requested);

        $this->withToken('the-takers-own-token')->postJson('/terminal/sessions/end', [])->assertSuccessful();

        $this->withToken($key)->postJson($continue, $asking)->assertOk();

        $this->assertFalse($chat->fresh()->is_wanted_back);
    }

    public function test_stop_and_open_stops_the_turn(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();

        $this->dispatch(new AskTerminalRunToLeaveCommand($chat->id, true));

        $run = DriverRun::query()->findOrFail($chat->fresh()->driver_run_id);

        $this->assertTrue($run->asResource()->isStopRequested);
    }
}
