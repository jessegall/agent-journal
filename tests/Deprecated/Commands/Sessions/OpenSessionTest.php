<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Exceptions\StartRefused;
use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Deprecated\Sessions\Models\SessionProject;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A session starts pinned to its profile's current revision with that revision's policy frozen before its stack opens,
 * so the stack reads the same profile a restart reads; it opens in every project its agent works in, the main one
 * first, and a retired revision or a project folder that is not ready starts no session.
 */
#[TestsCommand(OpenSessionCommand::class)]
final class OpenSessionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_start_freezes_its_profile_revisions_policy(): void
    {
        $session = $this->journal->owner()->installProfiles()->createAgent('Main')->latestSession()->sole();
        $current = $this->journal->profileCalled(StartProfileKey::fromString('agent'))->currentRevision->revision;

        $policy = AgentSessionResolver::one($session->id)->resolve()->frozen_policy->get();

        $this->assertSame(['agent', $current], [$policy->profileKey?->key, $policy->startRevision]);
    }

    public function test_a_session_opens_in_every_project_its_agent_works_in_the_main_one_first(): void
    {
        $this->journal->owner()->installProfiles()->exportFolders(['orchard' => '/srv/orchard', 'books' => '/srv/books'])->idleAgent('Main');
        $orchard = $this->journal->readyFolder('orchard', 'Orchard')->project_id;
        $books = $this->journal->readyFolder('books', 'Books')->project_id;
        $agentId = $this->journal->agentCalled('Main')->id;
        $this->journal->asOwner(new GiveProjectToAgentCommand($orchard, $agentId, WorkspaceMode::Direct));
        $this->journal->asOwner(new GiveProjectToAgentCommand($books, $agentId, WorkspaceMode::Worktree));

        $this->journal->startSession('Main', 'First');

        $records = array_values(AgentSessionResolver::one($this->journal->sessionOf('Main')->id)->resolve()->projects->all());
        $actual = array_map(fn (SessionProject $record) => [$record->project_id, $record->mode, $record->is_main, $record->worktree !== null], $records);
        $this->assertSame(
            [[$orchard, WorkspaceMode::Direct, true, false], [$books, WorkspaceMode::Worktree, false, true]],
            $actual,
        );
    }

    public function test_an_agent_whose_project_folder_is_not_ready_starts_no_session(): void
    {
        $this->journal->owner()->installProfiles()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Main');
        $folder = $this->journal->readyFolder('orchard', 'Orchard');
        $agentId = $this->journal->agentCalled('Main')->id;
        $this->journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $agentId, WorkspaceMode::Direct));
        $folder->remove();
        $this->expectException(ProjectFolderRefused::class);

        $this->journal->startSession('Main', 'First');
    }

    public function test_a_retired_revision_starts_no_session(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Main')->startSession('Main', 'First');
        $this->journal->retireProfile(StartProfileKey::fromString('agent'));
        $this->expectException(StartRefused::class);

        $this->journal->startSession('Main', 'Second');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
