<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\Tests\Support\SeedsProjects;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteProjectTool::class)]
final class DeleteProjectToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProjects;
    use SeedsStorage;

    public function test_the_project_goes(): void
    {
        $project = $this->project();

        JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_an_agent_cannot_agree_to_lose_work_and_gets_the_sentence_that_a_user_must_confirm(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();

        $this->readyCopy($project, $docker);

        $docker->output = "new 12 notes.txt\nfingerprint of-the-notes";

        JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])
            ->assertHasErrors([ProjectRefused::filesNotChecked()->getMessage()]);

        JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])
            ->assertHasErrors([ProjectRefused::lossNeedsUser()->getMessage()]);
    }

    public function test_someone_the_project_does_not_belong_to_cannot_delete_it(): void
    {
        $project = $this->project();

        $this->actor();

        $this->asActor($this->agentActor(), static function () use ($project): void {
            JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])->assertHasErrors();
        });

        $this->assertDatabaseHas('projects', ['id' => $project->id]);

        JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])->assertHasNoErrors();
    }
}
