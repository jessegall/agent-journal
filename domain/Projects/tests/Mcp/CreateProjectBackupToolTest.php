<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Mcp\Tools\CreateProjectBackupTool;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[ToolTest(CreateProjectBackupTool::class)]
final class CreateProjectBackupToolTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_agent_starts_a_backup_of_the_project(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        JournalServer::tool(CreateProjectBackupTool::class, ['project' => $project->id])->assertHasNoErrors();

        $this->assertDatabaseHas('project_backups', ['project_id' => $project->id]);
        Bus::assertDispatched(BackUpProjectStorage::class);
    }
}
