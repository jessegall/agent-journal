<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentSession;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The one way an agent's projects change: the agent works in exactly the set given from its next start, each project
 * in its mode, starting in the main one. Every way of changing them, giving, taking, choosing or a project's removal,
 * goes through it, so each refusal holds for all of them.
 */
final readonly class AgentProjectAssignment
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        #[Locked]
        private AgentResolver $agent,

        #[Locked]
        private ProjectFolderResolver $folder,

        #[Resolver]
        private AgentProjectResolver $project,

    ) {}

    /**
     * The agent works in the project too, in this mode, beside the projects it has; answers whether anything changed.
     *
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    public function give(Agent $agent, string $projectId, WorkspaceMode $mode): bool
    {
        $projects = AgentProjectSetData::ofAgent($agent->id)->withProject($projectId, $mode);

        return $this->change($agent, $projects);
    }

    public function take(Agent $agent, string $projectId): bool
    {
        $projects = AgentProjectSetData::ofAgent($agent->id)->withoutProject($projectId);

        return $this->change($agent, $projects);
    }

    /**
     * The agent leaves one project, as its removal asks; the projects it keeps are not checked again.
     */
    public function leave(Agent $agent, string $projectId): void
    {
        $projects = AgentProjectSetData::ofAgent($agent->id)->withoutProject($projectId);
        $this->applyProjects($agent, $projects);
    }

    /**
     * @throws ProjectFolderRefused when a chosen folder is not ready or does not offer its mode
     */
    public function change(Agent $agent, AgentProjectSetData $projects): bool
    {
        $this->assertNotInTerminal($agent);
        $before = AgentProjectSetData::ofAgent($agent->id);

        if ($before->equals($projects)) {
            return false;
        }

        foreach ($projects->projects as $choice) {
            $earlier = $this->choiceFor($before, $choice->projectId);

            if ($earlier === null || $earlier->mode !== $choice->mode) {
                $this->assertUsable($choice);
            }
        }

        $this->applyProjects($agent, $projects);

        return true;
    }

    public function restore(string $agentId, AgentProjectChangeData $change): bool
    {
        $agent = $this->agent->one($agentId)->resolve();

        if ($agent->project_revision !== $change->revision) {
            return false;
        }

        $this->applyProjects($agent, $change->previous);

        return true;
    }

    /**
     * The agent's rows become the set and the agent is placed in it, its records moving with its main project.
     */
    private function applyProjects(Agent $agent, AgentProjectSetData $projects): void
    {
        $this->writeRecords($agent, $projects);
        $earlierOwnerKey = $agent->projectOwner()->key();
        $agent->workIn($projects, $earlierOwnerKey);
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    private function assertUsable(AgentProjectChoiceData $choice): void
    {
        $refusal = ProjectFolderRefused::notReady($choice->projectId);
        $folder = $this->folder->forProject($choice->projectId)->resolveOrThrow($refusal);

        $folder->assertUsableIn($choice->mode);
    }

    /**
     * Each row by its own method: the ones left go first and the previous main one stops being main before the new main
     * is written, so one main row is held at every moment.
     */
    private function writeRecords(Agent $agent, AgentProjectSetData $projects): void
    {
        $records = array_values($this->project->forAgent($agent->id)->many()->resolve()->all());
        $kept = [];

        foreach ($records as $record) {
            $choice = $this->choiceFor($projects, $record->project_id);

            if ($choice === null) {
                $record->leave();
            } else {
                $record->keep($choice, false);
                $kept[$record->project_id] = $record;
            }
        }

        foreach ($projects->projects as $choice) {
            $isMain = $choice->projectId === $projects->mainProjectId;
            $record = $kept[$choice->projectId] ?? null;

            if ($record === null) {
                AgentProject::create($agent->id, $choice, $isMain);
            } else {
                $record->keep($choice, $isMain);
            }
        }
    }

    private function choiceFor(AgentProjectSetData $projects, string $projectId): AgentProjectChoiceData|null
    {
        return array_find($projects->projects, fn (AgentProjectChoiceData $choice) => $choice->projectId === $projectId);
    }

    /**
     * Refuses a change for an agent whose latest session runs in a terminal folder, which keeps its projects fixed.
     *
     * @throws AgentProjectChangeRefused
     */
    private function assertNotInTerminal(Agent $agent): void
    {
        $session = $this->session->latestFor($agent->id)->optional()->resolve();
        $inTerminal = $session->filter(static fn (AgentSession $latest) => $latest->host_machine_folder_id !== null);

        if ($inTerminal->isDefined()) {
            throw AgentProjectChangeRefused::terminalFolderIsFixed();
        }
    }
}
