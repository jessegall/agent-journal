<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Commands\TakeProjectFromAgent\TakeProjectFromAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(TakeProjectFromAgentCommand::class)]
final class TakeProjectFromAgentTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_removing_the_main_project_promotes_the_remaining_project(): void
    {
        $this->journal->owner()->idleAgent('Writer')->exportFolders(['manual' => '/srv/manual', 'library' => '/srv/library']);
        $writer = $this->journal->agentCalled('Writer');
        $manual = $this->journal->readyFolder('manual', 'Manual');
        $library = $this->journal->readyFolder('library', 'Library');

        $this->journal->asOwner(new GiveProjectToAgentCommand($manual->project_id, $writer->id, WorkspaceMode::Direct));
        $this->journal->asOwner(new GiveProjectToAgentCommand($library->project_id, $writer->id, WorkspaceMode::Direct));
        $this->journal->asOwner(new TakeProjectFromAgentCommand($manual->project_id, $writer->id));

        $records = array_values(AgentResolver::one($writer->id)->resolve()->projectRecords->all());
        $this->assertSame([$library->project_id], array_column($records, 'project_id'));
        $this->assertSame($library->project_id, $writer->refresh()->project_id);
    }
}
