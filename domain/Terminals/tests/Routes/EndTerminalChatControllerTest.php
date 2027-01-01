<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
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

    public function test_a_chat_of_a_user_says_why_its_agent_could_not_go_on(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $why = 'Codex isn\'t signed in on mac-2.';

        $this->withToken(self::TOKEN)->post(route('terminals.end'), ['failure' => $why])->assertNoContent();

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $starts = $this->domain(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($chat->inbox_id));

        $this->assertSame([$chat->agent_actor_id, $why], [$starts->sole()->actorId, $starts->sole()->failure->get()->reason]);
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
    }

    public function test_a_refused_sign_in_marks_the_account_of_the_agent_and_says_so(): void
    {
        $run = $this->startedChat(self::TOKEN);
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $accountId = $this->domain(AgentsApi::class)
            ->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get()->accountId;
        $account = Account::query()->findOrFail($accountId);
        $report = ['failure' => 'No answer.', 'refusedAccount' => $accountId];

        $this->withToken(self::TOKEN)->post(route('terminals.end'), $report)->assertNoContent();

        $starts = $this->domain(AgentsApi::class)->findAgentStarts(AgentStartFilters::inInbox($chat->inbox_id));
        $refusal = __('core.engine.drivers.accounts.refused.sign_in_refused', [
            'provider' => $account->provider->label(),
            'label' => $account->label,
        ]);

        $this->assertSame($account->isLocal(), $account->refresh()->sign_in_refused_at->isEmpty());
        $this->assertSame($refusal, $starts->sole()->failure->get()->reason);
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

    public function test_a_terminal_closed_in_the_middle_of_work_has_its_agent_go_on(): void
    {
        $chat = $this->closedAfter(interrupted: 'no');

        $this->assertTrue($chat->start_wanted_since->isDefined());
    }

    public function test_a_terminal_closed_after_a_person_interrupted_the_turn_stays_closed(): void
    {
        $chat = $this->closedAfter(interrupted: 'yes');

        $this->assertTrue($chat->start_wanted_since->isEmpty());
    }

    /**
     * The chat whose terminal closed during a turn, as its driver ends its session and then its program.
     */
    private function closedAfter(string $interrupted): TerminalChat
    {
        $run = $this->startedChat(self::TOKEN);
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));

        $calls = [
            new HookCall('UserPromptSubmit', [], ToolType::Other),
            new HookCall('SessionEnd', ['reason' => 'other', 'journal_interrupted' => $interrupted], ToolType::Other),
        ];

        foreach ($calls as $call) {
            $this->dispatch(new ReceiveHookCallCommand($run->id, $call));
        }

        $this->withToken(self::TOKEN)->post(route('terminals.end'))->assertNoContent();

        return $chat->refresh();
    }
}
