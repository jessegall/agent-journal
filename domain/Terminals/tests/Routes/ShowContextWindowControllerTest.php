<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\CompactionWindowReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Http\Controllers\ShowContextWindowController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowContextWindowController::class)]
final class ShowContextWindowControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    public function test_a_child_takes_the_size_of_its_parent_and_follows_when_the_user_changes_that(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->childOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 800_000);
        $this->assertSame('800000', $this->sizeOf($token));

        $this->work($parent, 600_000);
        $this->assertSame('600000', $this->sizeOf($token));
    }

    public function test_a_parent_whose_user_leaves_the_size_to_the_driver_again_gives_its_old_one_no_more(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->childOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 1_000_000);

        $call = new HookCall('PostToolUse', ['journal_context_percent' => 40], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($parent->driverRun->id, $call, HookResponse::neutral()));

        $setting = $this->app->make(Settings::class)->numberOf(CompactionWindowReader::TOKENS);

        $this->assertSame((string) $setting, $this->sizeOf($token));
    }

    public function test_a_size_the_user_chose_for_the_child_stays(): void
    {
        $parent = $this->startedParent();

        [$agentId, $token] = $this->childOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 800_000);
        $this->dispatch(new UpdateAgentCommand($agentId, UpdateAgentData::new(compactWindow: 500_000)));

        $this->assertSame('500000', $this->sizeOf($token));
    }

    public function test_the_setting_counts_while_nobody_chose_a_size(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->childOf($parent, new ClaudeAccountProvider(), 'haiku');

        $setting = $this->app->make(Settings::class)->numberOf(CompactionWindowReader::TOKENS);

        $this->assertSame((string) $setting, $this->sizeOf($token));
    }

    public function test_a_codex_child_of_a_claude_parent_gets_the_most_its_model_takes(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->childOf($parent, new CodexAccountProvider(), 'gpt-6-luna');

        $this->work($parent, 800_000);

        $this->assertSame('200000', $this->sizeOf($token));
    }

    public function test_the_next_turn_runs_on_the_model_and_the_effort_chosen_by_now(): void
    {
        $parent = $this->startedParent();

        [$agentId, $token] = $this->childOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->assertStringStartsWith('haiku ', $this->choiceOf($token));

        $this->dispatch(new UpdateAgentCommand($agentId, UpdateAgentData::new(model: 'sonnet', effort: 'high')));

        $this->assertStringStartsWith('sonnet high ', $this->choiceOf($token));
    }

    public function test_the_launcher_hears_whether_anything_still_waits_for_the_agent(): void
    {
        $run = $this->startedClaudeChat();

        $this->assertSame('no', $this->waitingOf('a-terminal-token'));

        $this->hold($run->actorId, 'message:7');
        $this->assertSame('yes', $this->waitingOf('a-terminal-token'));

        $this->dispatch(new WithdrawAgentNoticeCommand($run->actorId, ['message:7']));
        $this->assertSame('no', $this->waitingOf('a-terminal-token'));

        $this->hold($run->actorId, 'message:8');
        $this->assertSame('yes', $this->waitingOf('a-terminal-token'));
    }

    /**
     * Holds a notice from the source for the agent.
     */
    private function hold(string $actorId, string $source): void
    {
        $this->dispatch(new HoldAgentNoticeCommand($actorId, HoldAgentNoticeData::new($source, 'Read it.')));
    }

    /**
     * Whether the answer to the launcher says that something waits for its agent.
     */
    private function waitingOf(string $token): string
    {
        $response = $this->withToken($token)->post(route('terminals.context_window'))->assertSuccessful();

        return (string) $response->headers->get(WaiterHeader::TurnWaiting->value);
    }

    /**
     * The id of a new child agent of the parent, and the token of its run.
     *
     * @param  TerminalChat  $parent
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @return array{string, string}
     */
    private function childOf(TerminalChat $parent, AccountProvider $provider, string $model): array
    {
        $receipt = $this->dispatchedBy($parent, provider: $provider, model: $model);

        return [$receipt->agentId, $this->startsOf($parent)[0]->token];
    }

    /**
     * The parent uses a tool, whose hook names the size its user chose in its terminal.
     */
    private function work(TerminalChat $parent, int $size): void
    {
        $call = new HookCall('PostToolUse', ['journal_context_window' => $size], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($parent->driverRun->id, $call, HookResponse::neutral()));
    }

    /**
     * What the launcher of the child agent gets at the start of a turn.
     */
    private function sizeOf(string $token): string
    {
        return (string) $this->withToken($token)->post(route('terminals.context_window'))->assertOk()->getContent();
    }

    /**
     * The model, the effort and the other models the launcher of the child agent gets at the start of a turn.
     */
    private function choiceOf(string $token): string
    {
        $response = $this->withToken($token)->post(route('terminals.context_window'))->assertOk();

        return (string) $response->headers->get(WaiterHeader::TurnChoice->value);
    }
}
