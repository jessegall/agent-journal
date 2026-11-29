<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RunStopConditions;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\RunFenced\RunFencedCommand;
use App\Models\Agents\AgentRuntime;
use App\Models\Sessions\StopCheck;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StopCheckStatus;
use App\Values\StopCondition;
use Generator;

/**
 * Instructs the host to run the attempt's conditions under the session's fence on its runtime's host, the agent itself
 * waiting at its stop; the attempt of a session with no runtime stays pending, as no host can run its conditions.
 */
final readonly class RunStopConditionsHandler implements CommandHandler
{
    public function __construct(private SessionPolicyReader $policies) {}

    /**
     * @return Generator<int, RunFencedCommand, string, void>
     */
    public function handle(RunStopConditionsCommand $command): Generator
    {
        $attempt = StopCheck::query()->acrossSessions()->lockForUpdate()->findOrFail($command->attemptId);

        if ($attempt->status !== StopCheckStatus::Pending) {
            return;
        }

        $runtime = AgentRuntime::findForSession($attempt->session_id);

        if ($runtime === null) {
            return;
        }

        $conditions = $this->policies->policyFor($attempt->session_id)->stopConditions;

        if ($conditions->isEmpty()) {
            return;
        }

        $runs = array_map(
            fn (StopCondition $condition) => $condition->runIn($runtime->canonical_folder),
            $conditions->conditions,
        );

        $fenced = new RunFencedCommand(
            $runtime->host_id,
            $attempt->session_id,
            $runtime->liveAgentProcessIds(),
            $runs,
            $conditions->attemptSeconds * 1000,
        );

        $attempt->runUnder(yield $fenced);
    }
}
