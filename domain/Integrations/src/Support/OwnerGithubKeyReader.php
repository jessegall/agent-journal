<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

/**
 * Opens the GitHub key of an owner of the journal, for the download of the journal's own private code. Of several
 * accounts it takes the first connected one that reads the repository the journal comes from, as a later one may be for
 * another repository alone.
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
     * The key of an account an owner connected; none when no owner connected one.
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
     * The first account of an owner that reads the journal's repository, or the first one when none does.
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

        if ($accounts->count() < 2) {
            return Option::fromValue($accounts->first());
        }

        return Option::fromValue($accounts->first($this->readsJournal(...)) ?? $accounts->first());
    }

    /**
     * Whether GitHub lets the account read the repository the journal comes from.
     */
    private function readsJournal(IntegrationAccount $account): bool
    {
        return $this->github->canRead($this->keyOf($account), Str::after($this->repository, 'github.com/'));
    }

    /**
     * The key the account keeps sealed.
     */
    private function keyOf(IntegrationAccount $account): string
    {
        return $this->credentials->open($account->githubReference(), $account->secretOwner());
    }
}
