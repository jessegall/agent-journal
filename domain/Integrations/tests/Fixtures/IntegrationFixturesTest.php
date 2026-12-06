<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use Domain\Integrations\Resolvers\GithubHandoverResolver;
use App\Http\Handover\OneTimeCode;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\RefreshHookDatabase;

/**
 * A GitHub account arranged through the journal is read back as saved, its sealed token opening for its owner, and an
 * arranged GitHub CLI handover waits for its code.
 */
final class IntegrationFixturesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_arranged_github_account_holds_its_login_and_a_sealed_token(): void
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner', 'octo-owner');
        $account = $integrations->githubAccountOf('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $this->assertSame('octo-owner', $account->login);
        $opened = $store->open($account->credential_ref, $this->journal->actorCalled('Owner'), IntegrationProvider::Github);
        $this->assertSame(IntegrationFixtureBuilder::TOKEN, $opened);
    }

    public function test_a_sealed_credential_opens_for_its_owner_alone(): void
    {
        $credential = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->sealed('Owner');

        $store = $this->journal->service(IntegrationCredentialStore::class);
        $opened = $store->open($credential->reference, $this->journal->actorCalled('Owner'), IntegrationProvider::Github);

        $this->assertSame(IntegrationFixtureBuilder::TOKEN, $opened);
    }

    public function test_an_arranged_github_handover_waits_for_its_code(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubHandover('Owner');
        $digest = $this->journal->service(OneTimeCode::class)->digestOf(IntegrationFixtureBuilder::HANDOVER_CODE);

        $this->assertTrue(GithubHandoverResolver::isWaitingFor($digest)->resolve());
    }

    public function test_an_arranged_github_import_waits_and_with_a_credential_clones(): void
    {
        Queue::fake();
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');

        $waiting = $integrations->githubImport('Owner');
        $cloning = $integrations->githubImport('Owner', 'octo-owner/notes', 'one-clone-credential');

        $this->assertSame(GithubImportStatus::Waiting, $waiting->status);
        $this->assertSame(hash('sha256', 'one-clone-credential'), $cloning->credential_digest);
    }
}
