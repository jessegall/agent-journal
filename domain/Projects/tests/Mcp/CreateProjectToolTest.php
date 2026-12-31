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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProjectTool::class)]
final class CreateProjectToolTest extends EngineTestCase
{
    use SeedsStorage;

    private const string NAME = 'Agent journal';

    private const string REMOTE = 'https://github.com/octo-test/atlas.git';

    public function test_a_project_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::NAME,
            'folder' => '/Users/someone/projects/agent-journal',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => self::NAME]);
    }

    public function test_a_project_cloned_from_a_remote_keeps_its_branch_and_gets_a_volume(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::NAME,
            'remote' => self::REMOTE,
            'branch' => 'version-6',
        ])->assertHasNoErrors();

        $project = Project::query()->where('name', self::NAME)->sole();

        $this->assertSame(self::REMOTE, $project->remote->get());
        $this->assertSame('version-6', $project->branch->get());
        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }

    public function test_a_new_repository_is_created_where_the_server_has_no_folders(): void
    {
        $this->actor();

        $this->agentsDocker();

        config(['projects.host_folders' => false]);

        Queue::fake([PrepareProjectRepository::class]);

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::NAME,
            'startsRepository' => true,
        ])->assertHasNoErrors();

        $project = Project::query()->where('name', self::NAME)->sole();

        $this->assertSame(StorageOperationType::PrepareRepository, $project->allOperations()->sole()->type);
    }

    public function test_a_folder_is_refused_with_the_other_ways_where_the_server_has_no_folders(): void
    {
        $this->actor();

        config(['projects.host_folders' => false]);

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::NAME,
            'folder' => '/srv/projects/agent-journal',
        ])->assertHasErrors([__('projects.refused.host_folders_for_agents')]);

        $this->assertDatabaseMissing('projects', ['name' => self::NAME]);
    }
}
