<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\FollowAgentProjects\FollowAgentProjectsCommand;
use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use Illuminate\Support\Str;
use Tests\Fixtures\Projects\SessionProjectFixture;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(FollowAgentProjectsCommand::class)]
final class FollowAgentProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_adds_the_agents_new_project_to_the_session(): void
    {
        $original = SessionProjectFixture::open($this->journal);
        $agent = $this->journal->agentCalled('Writer');
        $new = $this->journal->readyFolder('books', 'Books');
        $this->journal->asOwner(new GiveProjectToAgentCommand($new->project_id, $agent->id, WorkspaceMode::Direct));

        $this->journal->asSystem(new FollowAgentProjectsCommand($original->session_id));

        $projects = AgentSessionResolver::one($original->session_id)->resolve()->projects;
        $this->assertSame([$original->project_id, $new->project_id], $projects->pluck('project_id')->values()->all());
        $this->assertSame($original->id, $projects->firstOrFail()->id);
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem(new FollowAgentProjectsCommand(strtolower((string) Str::ulid())));
    }
}
