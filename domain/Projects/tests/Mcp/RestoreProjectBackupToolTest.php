<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Mcp\Tools\RestoreProjectBackupTool;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[ToolTest(RestoreProjectBackupTool::class)]
final class RestoreProjectBackupToolTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_agent_restores_a_backup_beside_the_current_files(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $backup = $this->writtenBackup($project, $this->fakeSecrets());

        JournalServer::tool(RestoreProjectBackupTool::class, [
            'project' => $project->id,
            'backup' => $backup->id,
        ])->assertHasNoErrors();

        Bus::assertDispatched(RestoreBackupIntoVolume::class);
    }
}
