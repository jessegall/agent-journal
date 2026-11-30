<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\SetProjectAccess\SetProjectAccessCommand;
use App\Agents\Data\AgentProjectAccessData;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Enums\ProjectAccessStatus;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\ProjectAccessEdit;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentSession;
use App\Sessions\Contracts\AgentDirectory;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The agent works in Books, granted when it was made; the edits go to the local project, the one with a place the
 * owner can choose in a test.
 */
#[TestsCommand(SetProjectAccessCommand::class)]
final class SetProjectAccessTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_changing_one_project_leaves_the_others_intact_and_a_replay_keeps_its_receipt(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books');
        $agent = $journal->agentCalled('Ava');
        $booksId = $journal->projectCalled('Books')->id;
        $books = AgentProjectGrant::findOneOfAgentIn($agent->id, $booksId);
        $local = $this->localWorkspace();
        $command = new SetProjectAccessCommand(
            $agent->id,
            ProjectAccessEdit::grant($local, ProjectAccessSetting::ReadOnly),
            0,
        );

        $first = $journal->run($command, 'grant-local');
        $repeat = $journal->run($command, 'grant-local');
        $promoted = $journal->run(new SetProjectAccessCommand(
            $agent->id,
            ProjectAccessEdit::grant($local, ProjectAccessSetting::Writable),
            1,
        ));

        $this->assertSame(AgentProjectOutcome::Applied, $first->outcome);
        $this->assertEquals($first, $repeat);
        $this->assertSame(AgentProjectOutcome::Applied, $promoted->outcome);
        $granted = AgentProjectGrant::findOneOfAgentIn($agent->id, $local->projectId);
        $kept = AgentProjectGrant::findOneOfAgentIn($agent->id, $booksId);
        $this->assertSame(ProjectAccess::Writable, $granted?->access);
        $this->assertSame($books?->id, $kept?->id);
        $this->assertSame(ProjectAccess::Writable, $kept?->access);
        $this->assertEquals($books?->workspace, $kept?->workspace);
        $this->assertSame($books?->id, $agent->fresh()?->current_grant_id);
        $this->assertSame(2, $agent->fresh()?->project_revision);
    }

    public function test_an_edit_from_an_older_view_is_refused_and_saves_nothing(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books');
        $agent = $journal->agentCalled('Ava');
        $local = $this->localWorkspace();
        $journal->run(new SetProjectAccessCommand(
            $agent->id,
            ProjectAccessEdit::grant($local, ProjectAccessSetting::ReadOnly),
            0,
        ));

        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->run(new SetProjectAccessCommand(
                $agent->id,
                ProjectAccessEdit::remove($local->projectId),
                0,
            )),
        );

        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $local->projectId);
        $this->assertSame(ProjectAccess::ReadOnly, $grant?->access);
        $this->assertSame(1, $agent->fresh()?->project_revision);
    }

    public function test_the_access_the_agent_holds_already_is_refused_as_unchanged(): void
    {
        $journal = $this->journal->owner()->idleAgent('Ava');
        $agent = $journal->agentCalled('Ava');

        $journal->assertRefused(
            AgentProjectChangeRefused::class,
            fn () => $journal->run(new SetProjectAccessCommand(
                $agent->id,
                ProjectAccessEdit::grant($this->localWorkspace(), ProjectAccessSetting::Writable),
                0,
            )),
        );
    }

    public function test_an_addition_waits_for_the_session_and_a_removal_ends_it(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books')
            ->startSession('Ava', 'first');
        $agent = $journal->agentCalled('Ava');
        $session = $journal->sessionCalled('first');
        $booksId = $journal->projectCalled('Books')->id;
        $local = $this->localWorkspace();

        $added = $journal->run(new SetProjectAccessCommand(
            $agent->id,
            ProjectAccessEdit::grant($local, ProjectAccessSetting::ReadOnly),
            0,
        ));

        $this->assertSame(AgentProjectOutcome::Pending, $added->outcome);
        $this->assertSame(ProjectAccessSetting::Off, $added->effective);
        $this->assertFalse($session->fresh()?->hasEnded());
        $this->assertNull(AgentProjectGrant::findOneOfAgentIn($agent->id, $local->projectId));
        $this->assertSame(ProjectAccessStatus::Pending, $this->rowOf($agent->id, $local->projectId)->status);

        $removed = $journal->run(new SetProjectAccessCommand($agent->id, ProjectAccessEdit::remove($booksId), 1));

        $this->assertSame(AgentProjectOutcome::Applied, $removed->outcome);
        $this->assertTrue($removed->hasEndedSession);
        $this->assertTrue($session->fresh()?->hasEnded());
        $this->assertFalse(AgentSession::query()->runningFor($agent->id)->exists());
        $this->assertNull(AgentProjectGrant::findOneOfAgentIn($agent->id, $booksId));
    }

    public function test_a_failed_edit_stays_desired_and_saving_it_again_retries_it(): void
    {
        $journal = $this->journal->owner()->project('Books')->idleAgent('Ava', project: 'Books');
        $agent = $journal->agentCalled('Ava');
        $edit = ProjectAccessEdit::grant($this->localWorkspace(), ProjectAccessSetting::Writable);
        AgentProjectChange::create($agent, TestSelections::requestId(), $edit, null)->fail('The folder was gone.');

        $row = $this->rowOf($agent->id, $edit->projectId);
        $this->assertSame(ProjectAccessStatus::Failed, $row->status);
        $this->assertSame(ProjectAccessSetting::Writable, $row->desired);
        $this->assertSame(ProjectAccessSetting::Off, $row->effective);

        $retried = $journal->run(new SetProjectAccessCommand($agent->id, $edit, 0));

        $this->assertSame(AgentProjectOutcome::Applied, $retried->outcome);
        $this->assertSame(ProjectAccessStatus::Saved, $this->rowOf($agent->id, $edit->projectId)->status);
    }

    private function rowOf(string $agentId, string $projectId): AgentProjectAccessData
    {
        $rows = $this->app->make(AgentDirectory::class)->visibleAgent($agentId)->projectAccess;

        return array_values(array_filter($rows, fn ($row) => $row->projectId === $projectId))[0];
    }
}
