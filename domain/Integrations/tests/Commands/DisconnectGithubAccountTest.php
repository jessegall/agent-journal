<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\DisconnectGithubAccount\DisconnectGithubAccountCommand;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Exceptions\CredentialUnreadable;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Resolvers\IntegrationAccountResolver;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

#[TestsCommand(DisconnectGithubAccountCommand::class)]
final class DisconnectGithubAccountTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_disconnecting_removes_the_account_and_erases_its_sealed_token(): void
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');
        $reference = $integrations->githubAccountOf('Owner')->credential_ref;
        $owner = $this->journal->actorCalled('Owner');

        $this->journal->run(new DisconnectGithubAccountCommand());

        $this->assertNull(IntegrationAccountResolver::githubFor($owner)->optional()->resolve()->getOrElse(null));
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $this->assertThrows(fn () => $store->open($reference, $owner, IntegrationProvider::Github), CredentialUnreadable::class);
    }

    public function test_with_no_github_account_there_is_nothing_to_disconnect(): void
    {
        $this->journal->owner();

        $this->assertThrows(fn () => $this->journal->run(new DisconnectGithubAccountCommand()), IntegrationNotConnected::class);
    }
}
