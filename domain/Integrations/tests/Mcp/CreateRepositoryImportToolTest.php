<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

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
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('repository_imports', [
            'account_id' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'commit' => self::READABLE_COMMIT,
        ]);

        Bus::assertDispatched(CloneRepository::class);
    }

    public function test_a_named_branch_is_the_one_that_is_cloned(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'branch' => self::SECOND_BRANCH,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('repository_imports', [
            'account_id' => $account->id,
            'branch' => self::SECOND_BRANCH,
            'commit' => self::SECOND_COMMIT,
        ]);
    }

    public function test_a_branch_that_is_gone_is_refused_with_the_repository(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'branch' => 'gone',
        ])->assertHasErrors([RepositoryImportRefused::branchGone(self::READABLE_REPOSITORY, 'gone')->getMessage()]);

        $this->assertDatabaseEmpty('repository_imports');
    }
}
