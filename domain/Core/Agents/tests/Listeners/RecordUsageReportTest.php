<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Claude\HookProtocol;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use Domain\Core\Agents\Listeners\RecordUsageReport;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordUsageReport::class)]
final class RecordUsageReportTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_limits_a_terminal_reports_are_kept_on_the_account_when_the_turn_ends(): void
    {
        $host = $this->host();
        $runId = $this->runOf($host->actorId, 'claude');
        $account = Account::query()->findOrFail($host->accountId);

        $this->usageReport($runId, 'PreToolUse');
        $this->assertCount(0, $account->refresh()->usage_limits);

        $this->usageReport($runId, 'Stop');

        $limit = $account->refresh()->usage_limits[0];

        $this->assertSame(300, $limit->windowMinutes);
        $this->assertSame(43, $limit->usedPercent);
    }

    /**
     * Plays a hook call that carries what the relay read from the driver.
     */
    private function usageReport(string $runId, string $event): void
    {
        $limit = [
            'window_minutes' => 300,
            'used_percent' => 42.5,
            'resets_at' => now()->addHour()->getTimestamp(),
        ];

        $payload = [
            'hook_event_name' => $event,
            'journal_usage_limits' => [$limit],
        ];

        $call = new HookProtocol()->callOf($payload, None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }
}
