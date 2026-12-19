<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\WakeTerminalProgramController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(WakeTerminalProgramController::class)]
final class WakeTerminalProgramControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    private const string TOKEN = 'a-token-the-waiter-beside-the-program-has';

    public function test_the_waiter_gets_the_wake_line_once_work_waits_and_nothing_before(): void
    {
        $actorId = $this->agentActor()->actorId();

        $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf(self::TOKEN),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
            ),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertContent(JournalPrompt::of(__('agents.states.held_notices.wake')));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_the_waiting_line_of_a_terminal_chat_comes_with_the_way_its_owner_chose(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertHeader(WakeTerminalProgramController::DELIVERY_METHOD_HEADER, DeliveryMethod::Queue->value);
    }

    public function test_a_stopped_turn_notifies_the_waiter_to_interrupt_the_program_once(): void
    {
        $actorId = $this->agentActor()->actorId();

        $run = $this->dispatch(
            new CreateDriverRunCommand(
                $actorId,
                'chat',
                DriverRun::hashOf(self::TOKEN),
                driver: TerminalDriver::class,
                workingFolder: None::create(),
                type: DriverRunType::Terminal,
            ),
        );

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertHeader(
                WakeTerminalProgramController::DELIVERY_METHOD_HEADER,
                WakeTerminalProgramController::INTERRUPT_WAY,
            );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_a_waiter_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.wake'))->assertUnauthorized();
    }
}
