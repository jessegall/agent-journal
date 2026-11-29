<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RunStopConditions;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\RunLimited\RunLimitedCommand;
use App\Models\Agents\AgentRuntime;
use App\Models\Sessions\StopCheck;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StopCheckStatus;
use App\Values\StopCondition;
use Generator;

/**
 * Instructs the host to run the attempt's conditions under the session's gate on its runtime's host, the agent itself
 * waiting at its stop; the attempt of a session with no runtime stays pending, as no host can run its conditions.
 */
final readonly class RunStopConditionsHandler implements CommandHandler
{
    public function __construct(private SessionPolicyReader $policies) {}

    /**
     * @return Generator<int, RunLimitedCommand, string, void>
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

        $policy = $this->policies->policyFor($attempt->session_id);
        $conditions = $policy->stopConditions;

        if ($conditions->isEmpty()) {
            return;
        }

        // A worktree agent is judged in its own checkout and on its own branch, never in the shared root; a contained
        // one has its checkout mounted at its workspace already.
        $workspace = $policy->execution->workspace;
        $worktree = $workspace?->worktree;
        $isOnHost = ! $policy->execution->isOwnContainer();

        $checkout = $worktree !== null && $isOnHost
            ? "{$runtime->canonical_folder}/{$worktree}"
            : $runtime->canonical_folder;

        $branch = $worktree === null ? null : "journal/{$workspace->environmentId}/".basename($worktree);

        $runs = array_map(
            fn (StopCondition $condition) => $condition->runInCheckout($checkout, $branch),
            $conditions->conditions,
        );

        $limitedRun = new RunLimitedCommand(
            $runtime->host_id,
            $attempt->session_id,
            $runtime->liveAgentProcessIds(),
            $runs,
            $conditions->attemptSeconds * 1000,
        );

        $attempt->runUnder(yield $limitedRun);
    }
}
