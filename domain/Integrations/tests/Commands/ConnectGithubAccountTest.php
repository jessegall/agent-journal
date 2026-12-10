<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(ConnectGithubAccountCommand::class)]
final class ConnectGithubAccountTest extends TestCase
{
    use RefreshHookDatabase;

    private IntegrationFixtureBuilder $integrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class);
    }

    public function test_the_owner_connects_github_with_a_sealed_credential(): void
    {
        $credential = $this->integrations->sealed('Owner', 'octo-owner', '4242424');

        $accountId = $this->journal->run(new ConnectGithubAccountCommand($credential))->get()->id;

        $account = $this->integrations->githubAccountOf('Owner');
        $this->assertSame($accountId, $account->id);
        $this->assertSame(['octo-owner', '4242424', 1], [$account->login, $account->remote_id, $account->authorization_epoch]);
    }

    public function test_a_new_token_of_the_same_account_replaces_the_old_one_and_erases_it(): void
    {
        $this->integrations->githubAccount('Owner', 'octo-owner', '4242424');
        $first = $this->integrations->githubAccountOf('Owner');
        $replacement = $this->integrations->sealed('Owner', 'octo-owner', '4242424');

        $this->journal->run(new ConnectGithubAccountCommand($replacement));

        $account = $this->integrations->githubAccountOf('Owner');
        $this->assertSame([$first->id, 1, $replacement->reference], [$account->id, $account->authorization_epoch, $account->credential_ref]);
        $this->assertThrows(fn () => $this->opened($first->credential_ref), CredentialUnreadable::class);
    }

    public function test_a_token_of_another_github_account_starts_a_new_authorization(): void
    {
        $this->integrations->githubAccount('Owner', 'octo-owner', '4242424');

        $this->journal->run(new ConnectGithubAccountCommand($this->integrations->sealed('Owner', 'octo-other', '777')));

        $account = $this->integrations->githubAccountOf('Owner');
        $this->assertSame(['octo-other', 2], [$account->login, $account->authorization_epoch]);
    }

    private function opened(string $reference): string
    {
        $owner = $this->journal->actorCalled('Owner');

        return $this->journal->service(IntegrationCredentialStore::class)->open($reference, $owner, IntegrationProvider::Github);
    }
}
