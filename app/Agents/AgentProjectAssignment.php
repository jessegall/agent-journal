<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Dtos\AgentProjectChoice;
use App\Agents\Dtos\AgentProjectSet;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentSession;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;

/**
 * The one way an agent's projects change: the agent works in exactly the set given from its next start, each project
 * in its mode, starting in the main one. Every way of changing them, giving, taking, choosing or a project's removal,
 * goes through it, so each refusal holds for all of them.
 */
final readonly class AgentProjectAssignment
{
    /**
     * The agent works in the project too, in this mode, beside the projects it has; answers whether anything changed.
     *
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    public function give(Agent $agent, string $projectId, WorkspaceMode $mode): bool
    {
        $projects = AgentProjectSet::ofAgent($agent->id)->with($projectId, $mode);

        return $this->change($agent, $projects);
    }

    public function take(Agent $agent, string $projectId): bool
    {
        $projects = AgentProjectSet::ofAgent($agent->id)->without($projectId);

        return $this->change($agent, $projects);
    }

    /**
     * The agent leaves one project, as its removal asks; the projects it keeps are not checked again.
     */
    public function leave(Agent $agent, string $projectId): void
    {
        $projects = AgentProjectSet::ofAgent($agent->id)->without($projectId);
        $this->applyProjects($agent, $projects);
    }

    /**
     * @throws ProjectFolderRefused when a chosen folder is not ready or does not offer its mode
     */
    public function change(Agent $agent, AgentProjectSet $projects): bool
    {
        $session = AgentSession::findLatestOf($agent->id);

        if ($session !== null && $session->host_machine_folder_id !== null) {
            throw AgentProjectChangeRefused::terminalFolderIsFixed();
        }

        $before = AgentProjectSet::ofAgent($agent->id);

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

    /**
     * The agent's rows become the set and the agent is placed in it, its records moving with its main project.
     */
    private function applyProjects(Agent $agent, AgentProjectSet $projects): void
    {
        $this->writeRecords($agent, $projects);
        $earlierOwnerKey = $agent->projectOwner()->key();
        $agent->workIn($projects, $earlierOwnerKey);
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    private function assertUsable(AgentProjectChoice $choice): void
    {
        $folder = ProjectFolder::findLockedDestination($choice->projectId)
            ?? throw ProjectFolderRefused::notReady($choice->projectId);

        $folder->assertUsableIn($choice->mode);
    }

    /**
     * Each row by its own method: the ones left go first and the previous main one stops being main before the new main
     * is written, so one main row is held at every moment.
     */
    private function writeRecords(Agent $agent, AgentProjectSet $projects): void
    {
        $records = AgentProject::findOfAgent($agent->id);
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

    private function choiceFor(AgentProjectSet $projects, string $projectId): AgentProjectChoice|null
    {
        return array_find($projects->projects, fn (AgentProjectChoice $choice) => $choice->projectId === $projectId);
    }
}
