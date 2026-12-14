<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\WakeTerminalProgramController;
use PhpOption\None;

#[Tests(WakeTerminalProgramController::class)]
final class WakeTerminalProgramControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TOKEN = 'a-token-the-waiter-beside-the-program-has';

    public function test_the_waiter_gets_the_wake_line_once_work_waits_and_nothing_before(): void
    {
        $actorId = $this->agentActor()->getKey();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf(self::TOKEN), driver: TerminalDriver::class, workingFolder: None::create()));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();

        $notice = HoldAgentNoticeData::from(['source' => 'message:7', 'text' => 'Message 7 waits for you.']);

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $notice));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertContent(__('agents.states.root.wake'));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_a_waiter_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.wake'))->assertUnauthorized();
    }
}
