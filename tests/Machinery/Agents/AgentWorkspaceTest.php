<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\AgentCreation;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\AgentProjectChangeStage;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\ProjectAccessEdit;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Sessions\SessionPolicy;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Sessions\AgentSessions;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\StartPolicy;
use Illuminate\Database\QueryException;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent keeps the workspace it was made with: its project, environment, source and mode are stored with it and
 * read back unchanged, whatever its start preferences become later (story 'Retain frozen choice').
 */
#[TestsMachinery(Agent::class)]
final class AgentWorkspaceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_agent_stores_its_workspace_and_reads_it_back_after_its_preference_changes(): void
    {
        $project = Project::create('shop', 'Shop');
        $environment = Environment::createForDefault($project);
        $workspace = new ProjectWorkspace(
            $project->id,
            $environment->id,
            ProjectSourceType::Binding,
            '01JBINDING0000000000000001',
            WorkspaceMode::Worktree,
        );

        $agent = AgentCreation::create('Builder', 'writing-helper', $workspace);
        $agent->preferDriverType(DriverType::Headless);

        $this->assertEquals($workspace, Agent::query()->findOrFail($agent->id)->currentWorkspace()->get());
    }

    public function test_an_environment_of_another_project_is_refused(): void
    {
        $project = Project::create('shop', 'Shop');
        $elsewhere = Environment::createForDefault(Project::create('other', 'Other'));

        $this->expectException(QueryException::class);

        AgentCreation::create('Builder', 'writing-helper', new ProjectWorkspace(
            $project->id,
            $elsewhere->id,
            ProjectSourceType::Installation,
            $elsewhere->id,
            WorkspaceMode::Direct,
        ));
    }

    public function test_an_applied_workspace_advances_the_revision_and_withdrawal_leaves_it_unchanged(): void
    {
        $agent = AgentCreation::create('Independent', 'main-agent', new NoProject());
        $workspace = $this->localWorkspace();
        $edit = ProjectAccessEdit::grant($workspace, ProjectAccessSetting::Writable);
        $change = AgentProjectChange::create($agent, TestSelections::requestId(), $edit, null);
        $change->cancel();

        $this->assertSame(0, $agent->project_revision);
        $this->assertSame(AgentProjectChangeStage::Cancelled, $change->stage);
        $this->journal->assertRefused(AgentProjectChangeRefused::class, $change->markApplied(...));

        $applied = AgentProjectChange::create($agent, TestSelections::requestId(), $edit, null);
        AgentCreation::grant($agent, $workspace, ProjectAccess::Writable);
        $applied->markApplied();
        $this->assertSame(1, $agent->project_revision);
        $this->assertEquals($workspace, $agent->currentWorkspace()->get());

        $agent->unassignProject();

        $this->assertSame(2, $agent->project_revision);
        $this->assertTrue($agent->currentWorkspace()->isEmpty());
    }

    public function test_a_start_is_frozen_in_its_agents_workspace(): void
    {
        $start = TestStart::start();

        $frozen = SessionPolicy::create($start->session, FrozenWorkspace::ofAgent($start->agent), StartPolicy::mainOnHost());

        $this->assertSame(
            FrozenWorkspace::ofAgent($start->agent)->get()->toArray(),
            $frozen->execution_policy->workspace?->toArray(),
        );
        $this->assertSame(WorkspaceMode::Direct, $frozen->execution_policy->workspace?->mode);
    }

    public function test_a_turn_request_of_the_agent_starts_in_the_same_workspace_as_its_first_start(): void
    {
        $first = TestStart::start();
        $turnRequest = $this->app->make(AgentSessions::class)->start(
            $first->agent,
            TestSelections::of(),
            TestSelections::requestId(),
        );

        $this->assertEquals(
            SessionPolicy::create($first->session, FrozenWorkspace::ofAgent($first->agent), StartPolicy::mainOnHost())->execution_policy->workspace,
            SessionPolicy::create($turnRequest, FrozenWorkspace::ofAgent($first->agent), StartPolicy::mainOnHost())->execution_policy->workspace,
        );
    }
}
