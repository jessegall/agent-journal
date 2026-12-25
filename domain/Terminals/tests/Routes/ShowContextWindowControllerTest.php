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
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\ShowContextWindowController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalSubagents;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShowContextWindowController::class)]
final class ShowContextWindowControllerTest extends EngineTestCase
{
    use DispatchesLocalSubagents;
    use SeedsAccounts;

    public function test_a_subagent_takes_the_size_of_its_parent_and_follows_when_the_user_changes_that(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->subagentOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 800_000);
        $this->assertSame('800000', $this->sizeOf($token));

        $this->work($parent, 600_000);
        $this->assertSame('600000', $this->sizeOf($token));
    }

    public function test_a_parent_whose_user_leaves_the_size_to_the_driver_again_gives_its_old_one_no_more(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->subagentOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 1_000_000);

        $call = new HookCall('PostToolUse', ['journal_context_percent' => 40], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($parent->driverRun->id, $call, HookResponse::neutral()));

        $setting = $this->app->make(Settings::class)->numberOf(CompactionWindowReader::TOKENS);

        $this->assertSame((string) $setting, $this->sizeOf($token));
    }

    public function test_a_size_the_user_chose_for_the_subagent_stays(): void
    {
        $parent = $this->startedParent();

        [$agentId, $token] = $this->subagentOf($parent, new ClaudeAccountProvider(), 'haiku');

        $this->work($parent, 800_000);
        $this->dispatch(new UpdateAgentCommand($agentId, UpdateAgentData::new(compactWindow: 500_000)));

        $this->assertSame('500000', $this->sizeOf($token));
    }

    public function test_the_setting_counts_while_nobody_chose_a_size(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->subagentOf($parent, new ClaudeAccountProvider(), 'haiku');

        $setting = $this->app->make(Settings::class)->numberOf(CompactionWindowReader::TOKENS);

        $this->assertSame((string) $setting, $this->sizeOf($token));
    }

    public function test_codex_keeps_the_window_of_its_own_model_under_a_parent_on_claude(): void
    {
        $parent = $this->startedParent();

        [, $token] = $this->subagentOf($parent, new CodexAccountProvider(), 'gpt-6-luna');

        $this->work($parent, 800_000);

        $this->withToken($token)->post(route('terminals.context_window'))->assertNoContent();
    }

    /**
     * The id of a new subagent of the parent, and the token of its run.
     *
     * @param  TerminalChat  $parent
     * @param  AccountProvider  $provider
     * @param  string  $model
     * @return array{string, string}
     */
    private function subagentOf(TerminalChat $parent, AccountProvider $provider, string $model): array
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
     * What the launcher of the subagent gets at the start of a turn.
     */
    private function sizeOf(string $token): string
    {
        return (string) $this->withToken($token)->post(route('terminals.context_window'))->assertOk()->getContent();
    }
}
