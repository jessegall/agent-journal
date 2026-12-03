<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Project\ProjectService;
use App\Sessions\AgentSessions;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Support\Lifecycle\AgentLocks;

final readonly class FinishSessionStopHandler implements CommandHandler
{
    public function __construct(
        private AgentLocks $lifecycle,
        private AgentSessions $sessions,
        private ProjectService $projects,
        private SessionTokenService $tokens,
    ) {}

    public function handle(FinishSessionStopCommand $command): void
    {
        $subject = AgentSession::findById($command->sessionId);
        $agent = $this->lifecycle->lockExclusive($subject->agent_id);
        $this->sessions->holdChangeLock($agent->id);
        $session = AgentSession::findLockedForUpdate($subject->id);

        if (! $session->isDeparting()) {
            return;
        }

        $turn = SessionTurn::findLiveOf($session->id);
        $turn?->exit();
        $this->projects->release($session);
        $this->sessions->end($session);

        if ($session->loadMissing('sessionToken')->sessionToken !== null) {
            $this->tokens->revoke($session);
        }

        $switch = SessionSwitch::findFor($session);

        if ($switch === null) {
            return;
        }

        $switch->delete();

        if (! $agent->isRetired()) {
            $this->sessions->start($agent, $switch->driver, $switch->account_id, $switch->model, $switch->effort);
        }
    }
}
