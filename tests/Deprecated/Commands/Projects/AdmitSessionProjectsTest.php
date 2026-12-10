<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\AdmitSessionProjects\AdmitSessionProjectsCommand;
use Tests\Fixtures\Projects\SessionProjectFixture;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(AdmitSessionProjectsCommand::class)]
final class AdmitSessionProjectsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_admits_the_sessions_project_once(): void
    {
        $project = SessionProjectFixture::open($this->journal);
        $command = new AdmitSessionProjectsCommand($project->session_id);
        $this->assertFalse($project->isHolding());

        $this->journal->asSystem($command);
        $this->assertTrue($project->refresh()->isHolding());
        $revision = $project->revision;

        $this->journal->asSystem($command);

        $this->assertSame($revision, $project->refresh()->revision);
    }
}
