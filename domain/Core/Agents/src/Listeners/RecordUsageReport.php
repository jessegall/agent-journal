<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Cache\Repository;

/**
 * Records how much of an account's subscription is used when an agent in a terminal reports it while it works or at the
 * end of its turn, at most once in a few minutes.
 */
final readonly class RecordUsageReport
{
    /**
     * How long a report stands before the next one is recorded, in minutes; one with news is recorded at once.
     */
    private const int REPORT_MINUTES = 5;

    public function __construct(private CommandBus $commands, private Repository $cache) {}

    /**
     * Records the report on the account the agent works on; nothing for a call without one.
     */
    public function handle(HookCalled $event): void
    {
        foreach ($event->usageReport->filter($this->isNew($event->actorId, ?)) as $report) {
            foreach (Agent::query()->forActorIds([$event->actorId])->option() as $agent) {
                foreach ($agent->presentAccount() as $account) {
                    $isRecent = $account->hasUsageReportSince(now()->subMinutes(self::REPORT_MINUTES));

                    if (! $isRecent || $account->learnsFrom($report)) {
                        $this->commands->dispatch(new RecordUsageLimitsCommand($account->id, $report));
                    }
                }
            }
        }
    }

    /**
     * Whether the agent did not report the same use a moment ago, as it does with almost every tool.
     */
    private function isNew(string $actorId, RecordUsageLimitsData $report): bool
    {
        $used = array_map(static fn (UsageLimitData $limit): array => [
            $limit->slot(),
            $limit->usedPercent,
            $limit->resetsAt->timestamp,
        ], $report->usageLimits);

        $key = "agents.usage-report:{$actorId}:".sha1(serialize($used));

        return $this->cache->add($key, true, now()->addMinutes(self::REPORT_MINUTES));
    }
}
