<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopLapsedSubagents;

use App\Agents\AgentStopService;
use App\Agents\Values\SubagentOutcome;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentJob;
use Carbon\CarbonImmutable;

final readonly class StopLapsedSubagentsHandler implements CommandHandler
{
    /**
     * How long a parent's session may give no sign of life before its children are stopped.
     */
    public const int LEASE_SECONDS = 30;

    /**
     * The most open jobs one pass looks at; the next pass takes the rest.
     */
    private const int JOB_LIMIT = 200;

    public function __construct(private AgentStopService $stops) {}

    public function handle(StopLapsedSubagentsCommand $command): int
    {
        $now = CarbonImmutable::now();
        $lapsed = 0;

        $leaseStart = $now->subSeconds(self::LEASE_SECONDS);

        foreach (SubagentJob::query()->open()->limit(self::JOB_LIMIT)->get() as $job) {
            if (! AgentSession::isQuietWithIdSince($job->issuing_session_id, $leaseStart)) {
                continue;
            }

            $child = AgentSession::findLiveOf($job->child_agent_id);

            if ($child !== null) {
                $this->stops->stop($child);
            }

            $job->settle(SubagentOutcome::failed('Its parent ended or went quiet, so the child was stopped.'), $now);
            $lapsed++;
        }

        return $lapsed;
    }
}
