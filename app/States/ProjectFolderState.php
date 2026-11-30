<?php

declare(strict_types=1);

namespace App\States;

use App\Events\Sessions\AgentProjectAssigned;
use App\Sessions\Values\FrozenGrant;
use App\States\Attributes\StateType;
use App\States\Contracts\Work\UniqueState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\ProjectFolderStart;
use App\Support\Decisions\Decision;
use App\Support\Inputs\ToolFinished;
use App\Values\AgentText;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Shows the agent, after it switched projects, the folder its commands run in now, until its next tool ends; a later
 * switch shows it again. It never wakes the agent: switching is its own choice, nothing waits on it.
 */
#[StateType('core.projects.folder', schemaVersion: 1)]
final class ProjectFolderState extends AgentState implements UniqueState
{
    private string $folder;

    private bool $isTold = false;

    private readonly string $agentId;

    private readonly string $sessionId;

    public function __construct(ProjectFolderStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->folder = $start->folder;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isFinished(): bool
    {
        return $this->isTold;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.projects.folder', ['folder' => $this->folder]));
    }

    // ----------[ Hooks ]----------

    public function onToolFinished(ToolFinished $input): Decision
    {
        $this->isTold = true;

        return Decision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The agent switched again: it is told its new folder.
     */
    public function onAgentProjectAssigned(AgentProjectAssigned $event): void
    {
        if ($event->agentId === $this->agentId) {
            $this->folder = FrozenGrant::PROJECTS_FOLDER."/{$event->projectId}";
            $this->isTold = false;
        }
    }
}
