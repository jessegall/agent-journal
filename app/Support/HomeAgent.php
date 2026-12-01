<?php

declare(strict_types=1);

namespace App\Support;

use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Data\AgentWorkspaceData;
use App\Agents\Drivers\Enums\DriverSwitchStage;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Enums\AgentAction;
use App\Agents\Enums\AgentPresence;
use App\Agents\ResumableConversation;
use App\Exceptions\SessionOutdated;
use App\Sessions\Enums\SessionActivityStatus;
use App\Sessions\SessionStartOutcome;

/**
 * An agent Home can show, live or idle: its name, whether it is retired, its live session with its process generation and the switch that last
 * moved it, the actions it offers now, the conversations a resume may continue, its latest start outcome the viewer
 * has not dismissed and the status all its views show.
 */
final readonly class HomeAgent
{
    /**
     * @param  list<AgentAction>  $actions
     * @param  list<ResumableConversation>  $conversations
     * @param  list<AgentProjectAccessData>  $projectAccess
     */
    public function __construct(
        public string $agentId,
        public string $name,
        public string $profileKey,
        public AssigneeIdentity $assignee,
        public bool $isRetired,
        public AgentPresence $presence,
        public string|null $sessionId,
        public int $sessionGeneration,
        public bool $hasTerminal,
        public string|null $switchId,
        public DriverSwitchStage|null $switchStage,
        public array $actions,
        public array $conversations,
        public string|null $startRefusal,
        public SessionStartOutcome|null $startOutcome,
        public AgentStatus $status,
        public string|null $sessionDriver = null,
        // The label of the driver the session was started on, as stored then.
        public string|null $sessionDriverLabel = null,
        // The model the session runs on, as the driver names it; none without a session.
        public string|null $sessionModel = null,
        // What holds the current runtime now, with the session and generation above it belongs to.
        public PauseReason $hold = PauseReason::None,
        // The effort the session runs at; none without a session.
        public string|null $sessionEffort = null,
        // Where its next session starts, from the workspace chosen when it was made.
        public AgentWorkspaceData|null $workspace = null,
        public int $projectRevision = 0,
        public string|null $waitingProjectLine = null,
        public string|null $failedProjectReason = null,
        // Every project the agent holds or the owner saved for it, with the saved and the held access.
        public array $projectAccess = [],
        public bool $runsInContainer = false,
        public string|null $avatarDriver = null,
    ) {}

    /**
     * Refuses a message written for another session than the one the agent runs now. The session's process may have
     * changed since, as a headless driver starts one for every turn: the message is written to the session.
     *
     * @throws SessionOutdated
     */
    public function assertRuns(string|null $sessionId): void
    {
        if ($this->sessionId !== $sessionId) {
            throw SessionOutdated::forAgent($this->agentId);
        }
    }

    /**
     * Whether a message to this agent starts its session: it has none, and no start or switch is under way.
     */
    public function isStartable(): bool
    {
        $state = $this->status->sessionState;

        return $this->sessionId === null && ($state === SessionActivityStatus::Stopped || $state->isStartRefused());
    }
}
