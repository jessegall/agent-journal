<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Commands\SwitchWorkWithoutTerminal\SwitchWorkWithoutTerminalCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Data\SwitchWorkWithoutTerminalData;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WantTerminalStartCommand::class)]
final class WantTerminalStartTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    private const string MARK = '0123456789abcdef0123456789abcdef';

    public function test_a_closed_terminal_may_start_only_after_a_minute(): void
    {
        $chat = $this->closedChat();

        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->assertTrue($chat->fresh()->start_wanted_since->isDefined());
        $this->assertFalse($chat->fresh()->canStartAgain());

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $this->assertTrue($chat->fresh()->canStartAgain());
    }

    public function test_an_open_terminal_is_never_started_beside(): void
    {
        $chat = $this->startedParent();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));
        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->assertTrue($chat->fresh()->start_wanted_since->isEmpty());
        $this->assertFalse($chat->fresh()->canStartAgain());
    }

    public function test_work_for_a_chat_of_an_unknown_machine_waits_for_one_opening(): void
    {
        $chat = $this->startedParent();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $this->assertTrue($chat->fresh()->waitsForOneOpening());
        $this->assertTrue($chat->fresh()->start_wanted_since->isDefined());
        $this->assertFalse($chat->fresh()->canStartAgain());
    }

    public function test_a_switch_that_is_off_keeps_the_work_waiting(): void
    {
        $chat = $this->closedChat();

        $this->dispatch(new SwitchWorkWithoutTerminalCommand($chat->id, SwitchWorkWithoutTerminalData::new(false)));
        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $this->assertTrue($chat->fresh()->start_wanted_since->isEmpty());
        $this->assertFalse($chat->fresh()->canStartAgain());
    }

    public function test_a_start_takes_a_permission_away_when_its_last_run_was_seen_without_it(): void
    {
        $this->assertFalse($this->startedAfter(['bypassPermissions', 'plan'], skipsBefore: true)->skips_permissions);
    }

    public function test_a_start_keeps_the_permission_its_terminal_had(): void
    {
        $this->assertTrue($this->startedAfter(['bypassPermissions'], skipsBefore: true)->skips_permissions);
    }

    public function test_a_start_never_gets_a_permission_its_terminal_did_not_have(): void
    {
        $this->assertFalse($this->startedAfter(['bypassPermissions'], skipsBefore: false)->skips_permissions);
    }

    public function test_a_terminal_that_waits_to_be_allowed_goes_first(): void
    {
        $chat = $this->closedChat();
        $data = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', 'a-secret'), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));
        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $this->assertFalse($chat->fresh()->canStartAgain());
    }

    public function test_a_run_that_never_reported_leaves_the_session_with_the_one_before(): void
    {
        $chat = $this->closedChat();
        $runId = $chat->driver_run_id;
        $call = new HookCall('UserPromptSubmit', ['permission_mode' => 'default'], ToolType::Other);

        $this->dispatch(new ReceiveHookCallCommand($runId, $call));

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $chat->refresh();

        $this->resumeAt(new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version), $chat);

        $this->assertNotSame($runId, $chat->fresh()->driver_run_id);
        $this->assertSame($runId, $chat->fresh()->sessionRunId());
    }

    public function test_two_programs_that_take_the_same_start_get_one_run(): void
    {
        $chat = $this->closedChat();

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $chat->refresh();

        $place = new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version);

        $this->resumeAt($place, $chat);

        $this->assertTrue($chat->fresh()->runs_without_terminal);
        $this->expectException(DomainRefusal::class);

        $this->resumeAt($place, $chat);
    }

    /**
     * The chat of an agent whose terminal, on a known machine, was closed.
     */
    private function closedChat(): TerminalChat
    {
        $chat = $this->startedParent();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        return $chat->fresh();
    }

    /**
     * The chat started again without its terminal, after its run named these permission modes.
     *
     * @param  list<string>  $modes
     * @param  bool  $skipsBefore
     * @return TerminalChat
     */
    private function startedAfter(array $modes, bool $skipsBefore): TerminalChat
    {
        $chat = $this->startedParent($skipsBefore);

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, self::MARK));

        foreach ($modes as $mode) {
            $call = new HookCall('UserPromptSubmit', ['permission_mode' => $mode], ToolType::Other);

            $this->dispatch(new ReceiveHookCallCommand($chat->driver_run_id, $call));
        }

        $this->dispatch(new ReceiveHookCallCommand($chat->driver_run_id, new HookCall('Stop', [], ToolType::Other)));
        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->travel(TerminalChat::REOPEN_SECONDS + 1)->seconds();

        $chat->refresh();

        $this->resumeAt(new AtPreviousHost($chat->id, $chat->driver_run_id, $chat->version), $chat);

        return $chat->refresh();
    }
}
