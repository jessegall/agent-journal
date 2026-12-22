<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Mcp\Tools\CreateProjectTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateProjectTool::class)]
final class CreateProjectToolTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SAMPLE_AGENT_JOURNAL = 'Agent journal';

    private const string REMOTE = 'https://github.com/octo-test/atlas.git';

    public function test_a_project_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => self::SAMPLE_AGENT_JOURNAL]);
    }

    public function test_a_project_cloned_from_a_remote_keeps_its_branch_and_gets_a_volume(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'remote' => self::REMOTE,
            'branch' => 'version-6',
        ])->assertHasNoErrors();

        $project = Project::query()->where('name', self::SAMPLE_AGENT_JOURNAL)->sole();

        $this->assertSame(self::REMOTE, $project->remote->get());
        $this->assertSame('version-6', $project->branch->get());
        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }
}
