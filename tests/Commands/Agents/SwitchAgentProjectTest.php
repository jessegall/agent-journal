<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\SetProjectAccess\SetProjectAccessCommand;
use App\Agents\Commands\SwitchAgentProject\SwitchAgentProjectCommand;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\ProjectAccessEdit;
use App\Models\Agents\AgentProjectGrant;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjects;
use Tests\TestCase;

/**
 * An agent moves itself to another project it holds a grant for, from the revision it saw; its other grants stay.
 */
#[TestsCommand(SwitchAgentProjectCommand::class)]
final class SwitchAgentProjectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_agent_switches_to_a_granted_project_once_and_choosing_it_again_changes_nothing(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books');
        $agent = $journal->agentCalled('Ava');
        $local = TestProjects::localWorkspace();
        $journal->run(new SetProjectAccessCommand($agent->id, ProjectAccessEdit::grant($local, ProjectAccessSetting::ReadOnly), 0));
        $journal->startSession('Ava', 'ava-1');

        $switched = $journal->runAs('Ava', new SwitchAgentProjectCommand($local->projectId, 1));
        $again = $journal->runAs('Ava', new SwitchAgentProjectCommand($local->projectId, 2));

        $this->assertSame(
            [$local->projectId, '/projects/'.$local->projectId, 2],
            [$switched->projectId, $switched->folder, $switched->revision],
        );
        $this->assertEquals($switched, $again);
        $this->assertSame(
            AgentProjectGrant::findOneOfAgentIn($agent->id, $local->projectId)?->id,
            $agent->fresh()?->current_grant_id,
        );
        $this->assertNotNull(AgentProjectGrant::findOneOfAgentIn($agent->id, $journal->projectCalled('Books')->id));
    }

    public function test_a_project_without_a_grant_and_a_switch_from_an_older_view_are_refused(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books');
        $agent = $journal->agentCalled('Ava');
        $local = TestProjects::localWorkspace();
        $journal->run(new SetProjectAccessCommand($agent->id, ProjectAccessEdit::grant($local, ProjectAccessSetting::ReadOnly), 0));
        $journal->startSession('Ava', 'ava-1');

        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->runAs('Ava', new SwitchAgentProjectCommand('01m7y41pesrb3jvbxmhd5ssfer', 1)),
        );
        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->runAs('Ava', new SwitchAgentProjectCommand($local->projectId, 0)),
        );
    }
}
