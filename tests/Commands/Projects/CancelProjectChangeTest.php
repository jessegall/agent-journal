<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\AgentProjectChange;
use App\Projects\Commands\CancelProjectChange\CancelProjectChangeCommand;
use App\Projects\Commands\ChooseProjectWorkspace\ChooseProjectWorkspaceCommand;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner cancels a change still waiting for the agent's session: it never applies, so the agent stays where it
 * was after the session left.
 */
#[TestsCommand(CancelProjectChangeCommand::class)]
final class CancelProjectChangeTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_a_cancelled_change_never_applies(): void
    {
        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer');
        $projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
        $writer = $this->journal->agentCalled('Writer');
        $before = $writer->project_id;
        $this->journal->asOwner(new EditProjectGrantCommand($projectId, $writer->id, ProjectAccessSetting::ReadOnly));
        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($writer->id, $projectId, 'request-1'));
        $change = AgentProjectChange::query()->sole();

        $this->journal->asOwner(new CancelProjectChangeCommand($writer->id, $change->id));
        $this->journal->asOwner(new StopAgentCommand($writer->id));

        $this->assertSame(AgentProjectChangeStage::Cancelled, $change->refresh()->stage);
        $this->assertSame($before, $writer->refresh()->project_id);
    }
}
