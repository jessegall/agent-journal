<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use App\Support\Handover\OneTimeCode;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\TestCase;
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
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubAccount('Owner', 'octo-owner');
        $account = $integrations->githubAccountOf('Owner');
        $store = $this->journal->service(IntegrationCredentialStore::class);

        $this->assertSame('octo-owner', $account->login);
        $opened = $store->open($account->credential_ref, $this->journal->actorCalled('Owner'), IntegrationProvider::Github);
        $this->assertSame(IntegrationFixtures::TOKEN, $opened);
    }

    public function test_an_arranged_github_handover_waits_for_its_code(): void
    {
        $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubHandover('Owner');
        $digest = $this->journal->service(OneTimeCode::class)->digestOf(IntegrationFixtures::HANDOVER_CODE);

        $this->assertTrue(GithubHandover::isWaitingFor($digest));
    }
}
