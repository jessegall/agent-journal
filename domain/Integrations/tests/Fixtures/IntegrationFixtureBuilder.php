<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Fixtures;

use App\Bus\Enums\CommandEntry;
use App\Http\Handover\OneTimeCode;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Commands\ImportGithubRepository\ImportGithubRepositoryCommand;
use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\Commands\StartGithubClone\StartGithubCloneCommand;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubRepositoryReader;
use Domain\Integrations\Support\IntegrationCredentialStore;
use SensitiveParameter;
use Tests\Support\Seeding\TestJournal;

/**
 * Connected accounts arranged through the journal: a GitHub account of the named owner, its token sealed as the real
 * connection seals it.
 */
final readonly class IntegrationFixtureBuilder
{
    public const string TOKEN = 'gho_fixturetoken';

    /**
     * The one-time code of an arranged GitHub CLI handover, as its line would carry it.
     */
    public const string HANDOVER_CODE = 'Hq4nZ8vT2pL7wR4nY8bF1cH6jD0sA5gE2uZ9qW3tV7k';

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
    public function sealed(
        string $owner,
        string $login = 'octo-owner',
        string $remoteId = '4242424',
        CredentialSource $source = CredentialSource::PastedToken,
    ): VerifiedCredential {
        $store = $this->journal->service(IntegrationCredentialStore::class);
        $reference = $store->seal($this->journal->actorCalled($owner), IntegrationProvider::Github, self::TOKEN);

        return new VerifiedCredential($remoteId, $login, $source, $reference);
    }

    /**
     * The named owner's GitHub CLI handover, waiting for the script of its line to hand the login over.
     */
    public function githubHandover(string $owner): self
    {
        $digest = $this->journal->service(OneTimeCode::class)->digestOf(self::HANDOVER_CODE);
        $this->journal->runAs($owner, new IssueGithubHandoverCommand($digest));

        return $this;
    }

    /**
     * The named owner's clone of a repository, asked for as Add project asks for it; with a credential given, cloning
     * with it as the clone worker starts it.
     */
    public function githubImport(
        string $owner,
        string $fullName = 'octo-owner/shop',
        #[SensitiveParameter]
        string|null $credential = null,
    ): GithubImport {
        $importId = $this->journal->runAs($owner, new ImportGithubRepositoryCommand('9000', $fullName))->get()->id;

        if ($credential !== null) {
            $start = new StartGithubCloneCommand($importId, hash('sha256', $credential));
            $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'repository clone', $start);
        }

        return GithubImport::query()->acrossActors()->whereKey($importId)->sole();
    }

    public function githubAccountOf(string $owner): IntegrationAccount
    {
        return app(GithubRepositoryReader::class)->connectedAccountOf($this->journal->actorCalled($owner));
    }
}
