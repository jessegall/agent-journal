<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TurnUsageReporter;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnUsageReporter::class)]
final class TurnUsageReporterTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;
    use SignsInOnMachines;

    /**
     * When the window of the reported limit starts again.
     */
    private const int RESETS_AT = 4102444800;

    public function test_a_turn_reported_by_the_waiter_fills_the_account_once(): void
    {
        [$start, $account] = $this->childOn(new ClaudeAccountProvider(), 'haiku');
        $report = $this->claudeTurn('turn 12-a', utilization: 0.03);

        $this->waiterSends($start, $report);
        $this->waiterSends($start, $report);

        $account->refresh();

        $this->assertSame(1000, $account->used_tokens);
        $this->assertSame([3], $account->usage_limits->toCollection()->pluck('usedPercent')->all());
    }

    public function test_the_same_limits_a_moment_later_write_nothing_and_new_ones_do(): void
    {
        [$start, $account] = $this->childOn(new ClaudeAccountProvider(), 'haiku');

        $this->waiterSends($start, $this->claudeTurn('turn running', utilization: 0.03, withResult: false));

        $first = $account->refresh()->updated_at;
        $this->travel(1)->minutes();
        $this->waiterSends($start, $this->claudeTurn('turn running', utilization: 0.03, withResult: false));

        $this->assertEquals($first, $account->refresh()->updated_at);

        $this->waiterSends($start, $this->claudeTurn('turn running', utilization: 0.05, withResult: false));

        $this->assertSame([5], $account->refresh()->usage_limits->toCollection()->pluck('usedPercent')->all());
        $this->assertSame(0, $account->used_tokens);
    }

    public function test_the_turn_counts_for_the_account_its_login_came_from(): void
    {
        [$start, $account] = $this->childOn(new ClaudeAccountProvider(), 'haiku');
        $other = $this->claudeAccount('Other');

        $this->waiterSends($start, $this->claudeTurn("turn 1-a\naccount {$other}", utilization: 0.5));

        $this->assertSame(1000, Account::query()->findOrFail($other)->used_tokens);
        $this->assertSame(0, $account->refresh()->used_tokens);
    }

    public function test_the_last_turn_of_a_codex_run_arrives_with_the_end_of_the_run(): void
    {
        [$start, $account] = $this->childOn(new CodexAccountProvider(), 'gpt-6-luna');
        $report = "turn 9-b\n".'{"type":"turn.completed","usage":{"input_tokens":70,"output_tokens":5}}'."\n";

        $this->withToken($start->token)->post(route('terminals.end'), ['usage' => $report])->assertNoContent();

        $this->assertSame(75, $account->refresh()->used_tokens);
    }

    /**
     * A child agent of a provider on the user's machine, with the account it runs on.
     *
     * @return array{TerminalAgentStartData, Account}
     */
    private function childOn(ClaudeAccountProvider|CodexAccountProvider $provider, string $model): array
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, provider: $provider, model: $model);
        $taken = $this->withToken('a-terminal-token')->post(route('terminals.subagents'), ['logins' => 1]);

        return [
            TerminalAgentStartData::from($taken->assertOk()->json('subagents.0')),
            Agent::query()->findOrFail($receipt->agentId)->account,
        ];
    }

    /**
     * What the launcher sends of a Claude turn that used 1000 tokens.
     */
    private function claudeTurn(string $mark, float $utilization, bool $withResult = true): string
    {
        $window = ['utilization' => $utilization, 'resetsAt' => self::RESETS_AT];
        $lines = [$mark, json_encode([
            'type' => 'rate_limit_event',
            'rate_limit_info' => ['unifiedWindows' => ['seven_day' => $window]],
        ])];

        if ($withResult) {
            $usage = [
                'input_tokens' => 100,
                'cache_creation_input_tokens' => 200,
                'cache_read_input_tokens' => 600,
                'output_tokens' => 100,
            ];
            $lines[] = json_encode(['type' => 'result', 'is_error' => false, 'usage' => $usage]);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The request the waiter beside the run makes with the report.
     */
    private function waiterSends(TerminalAgentStartData $start, string $report): void
    {
        $this->withToken($start->token)->post(route('terminals.processes'), ['usage' => $report])->assertSuccessful();
    }
}
