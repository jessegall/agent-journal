<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * Opens the GitHub key of an owner of the journal, for the download of the journal's own private code: that of the first
 * connected account that reads the repository. A public repository needs no key, so then none is given at all.
 */
final readonly class OwnerGithubKeyReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private IntegrationSecretReader $credentials,
        private JournalOwners $owners,
        private GithubClient $github,
        #[Config('journal.release.repository')]
        private string $repository,
    ) {}

    /**
     * The key of an account of an owner that reads the private repository the journal comes from; none otherwise.
     *
     * @return Option<string>
     */
    public function read(): Option
    {
        return $this->services->find(IntegrationManifestData::GITHUB)
            ->flatMap($this->accountOf(...))
            ->map($this->keyOf(...));
    }

    /**
     * The first account of an owner that reads the private repository the journal comes from.
     *
     * @param  IntegrationManifestData  $github
     * @return Option<IntegrationAccount>
     */
    private function accountOf(IntegrationManifestData $github): Option
    {
        $accounts = IntegrationAccount::query()
            ->approvedFor($github)
            ->forOwners($this->owners->ids())
            ->oldest('number')
            ->get();

        return Option::fromValue($accounts->first($this->readsPrivateJournal(...)));
    }

    /**
     * Whether the repository the journal comes from is private and GitHub lets the account read it.
     */
    private function readsPrivateJournal(IntegrationAccount $account): bool
    {
        return $this->github->canReadPrivate($this->keyOf($account), Str::after($this->repository, 'github.com/'));
    }

    /**
     * The key the account keeps sealed.
     */
    private function keyOf(IntegrationAccount $account): string
    {
        return $this->credentials->open(KeyPermit::of($account), $this->github->host());
    }
}
