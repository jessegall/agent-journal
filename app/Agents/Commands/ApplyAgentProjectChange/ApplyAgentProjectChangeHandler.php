<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentProjectChange;

use App\Agents\AgentProjectService;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Assignments\Exceptions\AssignmentProviderInvalid;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\AssignmentTypeUnavailable;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentSession;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Sessions\AgentSessions;
use App\Support\Lifecycle\AgentLocks;

final readonly class ApplyAgentProjectChangeHandler implements CommandHandler
{
    public function __construct(
        private AgentSessions $sessions,
        private AgentLocks $agents,
        private AgentProjectService $projects,
    ) {}

    public function handle(ApplyAgentProjectChangeCommand $command): void
    {
        $this->sessions->holdChangeLock($command->agentId);
        $agent = $this->agents->lockExclusive($command->agentId);
        $change = AgentProjectChange::findLockedOpenOf($agent->id);

        if ($change === null || $change->id !== $command->changeId || ! $change->hasEndedAwaitedSession()) {
            return;
        }

        if (AgentSession::query()->runningFor($agent->id)->exists()) {
            return;
        }

        if ($agent->isRetired()) {
            $change->fail(AgentProjectChangeRefused::retired($agent->name)->getMessage());

            return;
        }

        try {
            $this->projects->apply($agent, $change, $command->dispatchedBy());
        } catch (ProjectLocationRefused|AssignmentTypeUnavailable|AssignmentProviderInvalid $refusal) {
            $change->fail($refusal->getMessage());
        }
    }
}
