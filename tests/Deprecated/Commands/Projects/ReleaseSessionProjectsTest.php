<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;
use App\Deprecated\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use Tests\Fixtures\Projects\SessionProjectFixture;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ReleaseSessionProjectsCommand::class)]
final class ReleaseSessionProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_releases_the_project_after_a_session_has_a_turn(): void
    {
        $project = SessionProjectFixture::open($this->journal);
        $session = $this->journal->sessionCalled('First');
        $this->journal->asSystem(new AdmitSessionProjectsCommand($session->id));
        $command = new ReleaseSessionProjectsCommand($session->id);

        $this->journal->asSystem($command);
        $this->assertTrue($project->refresh()->isHolding());

        $session->createSessionTurn(TurnRequest::forSession($session, 'Read the new messages.', []));
        $this->journal->asSystem($command);

        $this->assertFalse($project->refresh()->isHolding());
        $this->assertNotNull($project->released_at);
    }
}
