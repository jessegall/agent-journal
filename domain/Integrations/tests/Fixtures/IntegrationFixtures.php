<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationCredentialStore;
use Tests\Support\Seeding\TestJournal;

/**
 * Connected accounts arranged through the journal: a GitHub account of the named owner, its token sealed as the real
 * connection seals it.
 */
final readonly class IntegrationFixtures
{
    public const string TOKEN = 'gho_fixturetoken';

    public function __construct(private TestJournal $journal) {}

    /**
     * The named owner's GitHub account, connected with a sealed token as that login and remote id.
     */
    public function githubAccount(string $owner, string $login = 'octo-owner', string $remoteId = '4242424'): self
    {
        $this->journal->runAs($owner, new ConnectGithubAccountCommand($this->sealed($owner, $login, $remoteId)));

        return $this;
    }

    /**
     * A credential sealed for the named owner, as the token controller hands it to the connecting command.
     */
    public function sealed(string $owner, string $login = 'octo-owner', string $remoteId = '4242424'): VerifiedCredential
    {
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $reference = $store->seal($this->journal->actorCalled($owner), IntegrationProvider::Github, self::TOKEN);

        return new VerifiedCredential($remoteId, $login, CredentialSource::PastedToken, $reference);
    }

    public function githubAccountOf(string $owner): IntegrationAccount
    {
        return IntegrationAccount::connectedGithubOf($this->journal->actorCalled($owner));
    }
}
