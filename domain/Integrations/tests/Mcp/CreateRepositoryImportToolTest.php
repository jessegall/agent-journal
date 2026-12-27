<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRepositoryImportTool::class)]
final class CreateRepositoryImportToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_an_agent_imports_with_the_account_of_the_user_its_chat_is_for(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $user = $this->actor();
        $agent = $this->agentActor();
        $account = $this->openEverywhere($this->connectedAccount($user));

        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent]);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, fn () => JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ])->assertHasNoErrors());

        $this->assertDatabaseHas('repository_imports', ['account_id' => $account->id]);
    }

    public function test_the_account_of_another_user_is_refused_like_one_that_does_not_exist(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $user = $this->actor();
        $agent = $this->newActor();
        $stranger = $this->newActor();
        $strangersAccount = $this->connectedAccount($stranger);
        $missingId = Str::lower((string) Str::ulid());

        $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent, $stranger]);

        foreach ([$strangersAccount->id, $missingId] as $accountId) {
            $this->asActor($agent, fn () => JournalServer::tool(CreateRepositoryImportTool::class, [
                'account' => $accountId,
                'repository' => self::READABLE_REPOSITORY,
            ])->assertHasErrors([__('core.policy.unavailable')]));
        }

        $this->assertDatabaseEmpty('repository_imports');

        Bus::assertNotDispatched(PrepareProjectVolume::class);
    }

    public function test_an_import_is_created_and_its_volume_queued(): void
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

        Bus::assertDispatched(PrepareProjectVolume::class);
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
