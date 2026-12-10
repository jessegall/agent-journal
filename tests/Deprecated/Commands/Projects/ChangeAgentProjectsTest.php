<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Agents\Commands\FailAgentRestart\FailAgentRestartCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentRestart;
use App\Deprecated\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\AgentProjectsStale;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Data\TurnRequest;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ChangeAgentProjectsCommand::class)]
final class ChangeAgentProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_failed_restart_restores_the_projects_before_all_joined_changes(): void
    {
        $this->journal->owner()->agent('Writer')->exportFolders(['manual' => '/srv/manual', 'work' => '/srv/work']);
        $writer = $this->journal->agentCalled('Writer');
        $request = TurnRequest::forSession($this->journal->sessionCalled('Writer'), 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');

        foreach (['manual' => 'Manual', 'work' => 'Work'] as $name => $label) {
            $folder = $this->journal->readyFolder($name, $label);
            $pick = new AgentProjectChoiceData($folder->project_id, WorkspaceMode::Direct);
            $choice = new AgentProjectSetData([$pick], $folder->project_id);
            $this->journal->asOwner(
                new ChangeAgentProjectsCommand(
                    $writer->id,
                    readAtRevision: $writer->project_revision,
                    projects: $choice,
                ),
            );
            $writer->refresh();
        }

        $restart = AgentRestart::query()->sole();
        $this->assertSame(RestartStage::Waiting, $restart->stage);
        $this->assertCount(1, array_values(AgentResolver::one($writer->id)->resolve()->projectRecords->all()));

        $this->journal->asOwner(new FailAgentRestartCommand($writer->id, $restart->id, 'The turn was lost.'));

        $this->assertSame([], array_values(AgentResolver::one($writer->id)->resolve()->projectRecords->all()));
        $this->assertTrue($restart->refresh()->projects_restored);
    }

    public function test_a_stale_project_change_keeps_the_newer_choice(): void
    {
        $this->journal->owner()->idleAgent('Writer')->exportFolders(['manual' => '/srv/manual']);
        $writer = $this->journal->agentCalled('Writer');
        $folder = $this->journal->readyFolder('manual', 'Manual');
        $choice = new AgentProjectChoiceData($folder->project_id, WorkspaceMode::Direct);
        $assigned = new AgentProjectSetData([$choice], $folder->project_id);
        $scratch = new AgentProjectSetData([]);
        $revision = $writer->project_revision;

        $this->journal->asOwner(
            new ChangeAgentProjectsCommand($writer->id, readAtRevision: $revision, projects: $assigned),
        );
        $stale = new ChangeAgentProjectsCommand($writer->id, readAtRevision: $revision, projects: $scratch);

        $this->assertThrows(fn () => $this->journal->asOwner($stale), AgentProjectsStale::class);
        $actual = array_column(array_values(AgentResolver::one($writer->id)->resolve()->projectRecords->all()), 'project_id');
        $this->assertSame(
            [$folder->project_id],
            $actual,
        );
    }
}
