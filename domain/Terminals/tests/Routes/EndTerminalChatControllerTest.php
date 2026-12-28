<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Terminals\Http\Controllers\EndTerminalChatController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndTerminalChatController::class)]
final class EndTerminalChatControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-of-the-driver-in-the-terminal';

    public function test_closing_the_driver_ends_its_run_and_shows_the_chat_offline_also_when_closed_twice(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();
        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->is_connected);

        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertUnauthorized();
    }

    public function test_an_unknown_token_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.end'))->assertUnauthorized();
    }

    public function test_a_closing_terminal_can_confirm_the_end_of_its_processes(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $this->domain(CurrentRun::class)->enter(DriverRun::query()->findOrFail($run->id)->asResource());
        $process = $this->asActor($run->actorId, fn (): mixed => $this->dispatch(
            new CreateBackgroundProcessCommand(CreateBackgroundProcessData::new('tests', 'sleep 60')),
        ));
        $this->withToken(self::TOKEN)->post(route('terminals.processes'))->assertOk();

        $this->post(route('terminals.end'), ['stoppedProcesses' => $process->id])->assertNoContent();

        $stopped = Process::query()->findOrFail($process->id);
        $this->assertSame(ProcessStatus::Stopped, $stopped->status);
        $this->assertSame(StopReason::RunEnded, $stopped->stop_reason->get());
    }
}
