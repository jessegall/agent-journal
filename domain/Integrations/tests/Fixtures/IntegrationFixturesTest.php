<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\TestCase;
use Tests\Support\RefreshHookDatabase;

/**
 * A GitHub account arranged through the journal is read back as saved, its sealed token opening for its owner.
 */
final class IntegrationFixturesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_arranged_github_account_holds_its_login_and_a_sealed_token(): void
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');
        $account = $integrations->githubAccountOf('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $this->assertSame('octo-owner', $account->login);
        $opened = $store->open($account->credential_ref, $this->journal->actorCalled('Owner'), IntegrationProvider::Github);
        $this->assertSame(IntegrationFixtures::TOKEN, $opened);
    }
}
