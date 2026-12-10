<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Agents\Enums\RestartSetting;
use App\Agents\Events\AgentProjectKept;
use App\Agents\Events\AgentProjectsChanged;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentRestart;
use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner gives an agent a project's verified folder: an idle agent works there too from its next start, its first
 * project its main one; the same project and mode again changes nothing even while a session runs, and a running
 * session, a mode the folder does not offer or a project without a folder is refused.
 */
#[TestsCommand(GiveProjectToAgentCommand::class)]
final class GiveProjectToAgentTest extends TestCase
{
    use RefreshHookDatabase;

    private string $projectId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard', 'plain' => '/srv/plain'])
            ->agent('Writer')
            ->idleAgent('Reader');
        $this->projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
    }

    public function test_an_idle_agent_works_in_the_folder_in_the_mode_given(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $revision = $reader->project_revision;

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Worktree));

        $reader->refresh();
        $records = array_values(AgentResolver::one($reader->id)->resolve()->projectRecords->all());
        $this->assertSame($this->projectId, $reader->project_id);
        $this->assertSame([[$this->projectId, WorkspaceMode::Worktree, true]], array_map(self::recordOf(...), $records));
        $this->assertSame($revision + 1, $reader->project_revision);
    }

    public function test_a_second_project_is_added_beside_the_first_which_stays_main(): void
    {
        $plain = $this->journal->readyFolder('plain', 'Plain');
        $reader = $this->journal->agentCalled('Reader');
        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));

        $this->journal->observeEvents(AgentProjectKept::class)
            ->asOwner(new GiveProjectToAgentCommand($plain->project_id, $reader->id, WorkspaceMode::Direct));
        $this->journal->assertEvent(
            AgentProjectKept::class,
            fn (AgentProjectKept $kept) => $kept->agentId === $reader->id && $kept->projectId === $this->projectId,
            count: 2,
        );

        $records = array_values(AgentResolver::one($reader->id)->resolve()->projectRecords->all());
        $actual = array_map(self::recordOf(...), $records);
        $this->assertSame(
            [[$this->projectId, WorkspaceMode::Direct, true], [$plain->project_id, WorkspaceMode::Direct, false]],
            $actual,
        );
        $this->assertSame($this->projectId, $reader->refresh()->project_id);
    }

    public function test_the_projects_changed_fact_carries_the_projects_before_and_after(): void
    {
        $plain = $this->journal->readyFolder('plain', 'Plain');
        $reader = $this->journal->agentCalled('Reader');
        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));

        $this->journal->observeEvents(AgentProjectsChanged::class)
            ->asOwner(new GiveProjectToAgentCommand($plain->project_id, $reader->id, WorkspaceMode::Direct));

        $this->journal->assertEvent(
            AgentProjectsChanged::class,
            fn (AgentProjectsChanged $changed) => $changed->agentId === $reader->id
                && $changed->previousProjectIds === [$this->projectId]
                && $changed->projectIds === [$this->projectId, $plain->project_id],
        );
    }

    public function test_the_same_project_and_mode_again_changes_nothing_even_while_a_session_runs(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));
        $this->journal->startSession('Reader', 'Reader at work')->observeEvents(AgentProjectsChanged::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $reader->id, WorkspaceMode::Direct));

        $this->journal->assertEventCount(AgentProjectsChanged::class, 0);
    }

    public function test_a_running_agent_takes_the_new_folder_through_a_restart(): void
    {
        $writer = $this->journal->agentCalled('Writer');

        $this->journal->asOwner(new GiveProjectToAgentCommand($this->projectId, $writer->id, WorkspaceMode::Direct));

        $restart = AgentRestart::query()->sole();
        $sessionProjects = array_values(AgentSessionResolver::one($restart->session_id)->resolve()->projects->all());
        $this->assertEquals([RestartSetting::Projects], $restart->settings->all());
        $this->assertSame([$this->projectId], array_column($sessionProjects, 'project_id'));
    }

    public function test_a_worktree_on_a_folder_that_offers_none_is_refused(): void
    {
        $plain = $this->journal->readyFolder('plain', 'Plain', allowsWorktrees: false);
        $reader = $this->journal->agentCalled('Reader');

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($plain->project_id, $reader->id, WorkspaceMode::Worktree));
    }

    public function test_a_project_without_an_exported_folder_is_refused(): void
    {
        $reader = $this->journal->agentCalled('Reader');
        $localId = $this->localProject()->id;

        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new GiveProjectToAgentCommand($localId, $reader->id, WorkspaceMode::Direct));
    }

    /**
     * @return array{string, WorkspaceMode, bool}
     */
    private static function recordOf(AgentProject $record): array
    {
        return [$record->project_id, $record->mode, $record->is_main];
    }
}
