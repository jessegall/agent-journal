<?php

declare(strict_types=1);

use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Support\Files\Dtos\RelativeWorkspacePath;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A session records the Git start of each of its projects on its session_projects row, so the session's own one goes.
 * Each open session is given its agent's projects first, the main one carrying the session's Git start.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->openProjectsOfOpenSessions();
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->dropColumn(['git_observed_at', 'start_commit', 'start_branch']);
        });
    }

    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->timestampTz('git_observed_at')->nullable();
            $table->string('start_commit', 64)->nullable();
            $table->string('start_branch')->nullable();
        });
    }

    private function openProjectsOfOpenSessions(): void
    {
        $sessions = DB::table('agent_sessions')->whereNull('ended_at')
            ->get(['id', 'agent_id', 'git_observed_at', 'start_commit', 'start_branch']);

        /** @var object{id: string, agent_id: string, start_commit: string|null, start_branch: string|null} $session */
        foreach ($sessions as $session) {
            $projects = DB::table('agent_projects')
                ->join('project_folders', 'project_folders.project_id', '=', 'agent_projects.project_id')
                ->where('agent_projects.agent_id', $session->agent_id)
                ->where('project_folders.status', ProjectFolderStatus::Ready->value)
                ->orderByDesc('agent_projects.is_main')
                ->get(['agent_projects.project_id', 'agent_projects.mode', 'agent_projects.is_main', 'project_folders.id']);

            /** @var object{id: string, project_id: string, mode: string, is_main: bool} $project */
            foreach ($projects as $project) {
                DB::table('session_projects')->insert($this->sessionProjectRow($session, $project));
            }
        }
    }

    /**
     * @param  object{id: string, agent_id: string, start_commit: string|null, start_branch: string|null}  $session
     * @param  object{id: string, project_id: string, mode: string, is_main: bool}  $project
     * @return array<string, mixed>
     */
    private function sessionProjectRow(object $session, object $project): array
    {
        $isMain = (bool) $project->is_main;
        $isWorktree = $project->mode === WorkspaceMode::Worktree->value;
        $worktree = RelativeWorkspacePath::agentWorktree($project->project_id, $session->agent_id)->path;

        return [
            'id' => Str::ulid()->toBase32(),
            'session_id' => $session->id,
            'project_id' => $project->project_id,
            'folder_id' => $project->id,
            'mode' => $project->mode,
            'is_main' => $isMain,
            'worktree' => $isWorktree ? $worktree : null,
            'start_commit' => $isMain ? $session->start_commit : null,
            'start_branch' => $isMain ? $session->start_branch : null,
            'created_at' => now(),
        ];
    }
};
