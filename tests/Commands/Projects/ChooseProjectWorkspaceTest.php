<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Projects\Commands\ChooseProjectWorkspace\ChooseProjectWorkspaceCommand;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use App\Projects\Exceptions\ProjectLocationRefused;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner chooses the granted project an agent works in: an agent without a running session moves at once, one with
 * a running session moves once that session left, asking twice changes nothing more, and a project the agent holds no
 * grant in is refused.
 */
#[TestsCommand(ChooseProjectWorkspaceCommand::class)]
final class ChooseProjectWorkspaceTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private string $projectId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer')->idleAgent('Reader');
        $this->projectId = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
    }

    public function test_an_agent_without_a_running_session_moves_at_once(): void
    {
        $reader = $this->granted('Reader');

        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($reader->id, $this->projectId, 'request-1'));

        $this->assertSame($this->projectId, $reader->refresh()->project_id);
    }

    public function test_a_running_agent_moves_once_its_session_left_and_a_replay_adds_nothing(): void
    {
        $writer = $this->granted('Writer');
        $before = $writer->project_id;

        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($writer->id, $this->projectId, 'request-1'));
        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($writer->id, $this->projectId, 'request-1'));

        $this->assertSame($before, $writer->refresh()->project_id);
        $this->assertSame(1, AgentProjectChange::query()->count());

        $this->journal->asOwner(new StopAgentCommand($writer->id));

        $this->assertSame($this->projectId, $writer->refresh()->project_id);
        $this->assertSame(AgentProjectChangeStage::Applied, AgentProjectChange::query()->sole()->stage);
    }

    public function test_a_project_without_a_grant_is_refused(): void
    {
        $reader = $this->journal->agentCalled('Reader');

        $this->expectException(ProjectLocationRefused::class);

        $this->journal->asOwner(new ChooseProjectWorkspaceCommand($reader->id, $this->projectId, 'request-1'));
    }

    private function granted(string $name): Agent
    {
        $agent = $this->journal->agentCalled($name);
        $this->journal->asOwner(new EditProjectGrantCommand($this->projectId, $agent->id, ProjectAccessSetting::ReadOnly));

        return $agent;
    }
}
