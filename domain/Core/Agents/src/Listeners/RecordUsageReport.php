<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Models\Agent;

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

    public function __construct(private CommandBus $commands) {}

    /**
     * Records the report on the account the agent works on; nothing for a call without one.
     */
    public function handle(HookCalled $event): void
    {
        foreach ($event->usageReport as $report) {
            foreach (Agent::query()->forActorIds([$event->actorId])->option() as $agent) {
                $isRecent = $agent->account->hasUsageReportSince(now()->subMinutes(self::REPORT_MINUTES));

                if (! $isRecent || $agent->account->learnsFrom($report)) {
                    $this->commands->dispatch(new RecordUsageLimitsCommand($agent->account_id, $report));
                }
            }
        }
    }
}
