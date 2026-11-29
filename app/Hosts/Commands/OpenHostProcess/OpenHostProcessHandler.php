<?php

declare(strict_types=1);

namespace App\Hosts\Commands\OpenHostProcess;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\HostInstructionPlacement;
use App\Models\Agents\AgentRuntime;
use App\Models\Hosts\HostProcess;
use App\Models\Sessions\SessionProcess;
use App\Sessions\Contracts\SessionPolicyReader;

/**
 * Makes the process and its open instruction on a host that speaks protocol 1 and is not revoked.
 */
final readonly class OpenHostProcessHandler implements CommandHandler
{
    public function __construct(
        private HostInstructionPlacement $placement,
        private SessionPolicyReader $policies,
    ) {}

    public function handle(OpenHostProcessCommand $command): string
    {
        $host = $this->placement->orderingHost($command->hostId);
        $host->assertProcessCanOpen();
        $runtime = $command->runtimeId === null ? null : AgentRuntime::query()->whereKey($command->runtimeId)->sole();

        $start = null;
        $plan = $command->plan;

        // Every process of a start runs under its session's gate, which the session's stop conditions close.
        if ($command->sessionProcessId !== null) {
            $start = SessionProcess::findLockedById($command->sessionProcessId);
            $plan = $plan->withGate($start->session_id);
        }

        if ($plan->container === null && $runtime !== null && $this->requiresScratchFolder($runtime)) {
            $plan = $plan->makingFolder();
        }

        $process = HostProcess::create($host, $runtime, $plan, $start);
        $this->placement->forOpening($process, $plan, $command->source);

        return $process->getKey();
    }

    private function requiresScratchFolder(AgentRuntime $runtime): bool
    {
        $sessionId = $runtime->agent_session_id;

        return $this->policies->isFrozenFor($sessionId)
            && $this->policies->policyFor($sessionId)->execution->workspace === null;
    }
}
