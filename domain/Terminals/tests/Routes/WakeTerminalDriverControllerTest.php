<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\WakeTerminalDriverController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(WakeTerminalDriverController::class)]
final class WakeTerminalDriverControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    /**
     * The token.
     */
    private const string TOKEN = 'a-token-the-waiter-beside-the-driver-has';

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
            ->assertContent(JournalPrompt::of(__('agents.prompts.message_waiting')));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_the_waiting_line_of_a_terminal_chat_comes_with_the_way_its_owner_chose(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $data = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $data));

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))
            ->assertOk()
            ->assertHeader(WakeTerminalDriverController::DELIVERY_METHOD_HEADER, DeliveryMethod::Queue->value);
    }

    public function test_a_driver_at_work_is_not_woken_until_its_turn_ended_or_fell_silent(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->dispatch(
            new HoldAgentNoticeCommand($run->actorId, HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.')),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();

        $this->travel(4)->minutes();
        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertOk();
    }

    public function test_a_driver_that_stopped_is_woken_at_once_for_what_came_while_it_stopped(): void
    {
        $run = $this->startedChat(self::TOKEN);

        $this->report($run->id, 'UserPromptSubmit', ['prompt' => 'Go on.']);
        $this->report($run->id, 'Stop', []);
        $this->dispatch(
            new HoldAgentNoticeCommand($run->actorId, HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.')),
        );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertOk();
    }

    public function test_a_stopped_turn_notifies_the_waiter_to_interrupt_the_driver_once(): void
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
                WakeTerminalDriverController::DELIVERY_METHOD_HEADER,
                WakeTerminalDriverController::INTERRUPT_WAY,
            );

        $this->withToken(self::TOKEN)->post(route('terminals.wake'))->assertNoContent();
    }

    public function test_a_waiter_without_a_live_run_is_refused(): void
    {
        $this->withToken('no-such-run')->post(route('terminals.wake'))->assertUnauthorized();
    }

    /**
     * Records a hook call of the run.
     *
     * @param  string  $runId
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return void
     */
    private function report(string $runId, string $event, array $payload): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ReceiveHookCallCommand($runId, $call));
    }
}
