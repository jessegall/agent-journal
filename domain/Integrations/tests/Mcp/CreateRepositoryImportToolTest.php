<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;

#[ToolTest(CreateRepositoryImportTool::class)]
final class CreateRepositoryImportToolTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_an_import_is_created_and_its_clone_queued(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'branch' => self::READABLE_BRANCH,
            'commit' => self::READABLE_COMMIT,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('repository_imports', [
            'account_id' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'commit' => self::READABLE_COMMIT,
        ]);

        Bus::assertDispatched(CloneRepository::class);
    }
}
