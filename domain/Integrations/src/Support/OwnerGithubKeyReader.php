<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Opens the GitHub key of an owner of the journal, for the download of the journal's own private code: that of the first
 * account that updates may use and that reads the repository. A public repository needs no key, and GitHub that is off
 * for the whole journal gives none.
 */
final readonly class OwnerGithubKeyReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private IntegrationSecretReader $credentials,
        private JournalOwners $owners,
        private GithubClient $github,
        private ServiceSwitchReader $switches,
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
        $account = $this->accountsWith(UpdateUse::Allowed)->first($this->readsPrivateJournal(...));

        return Option::fromValue($account)->map($this->keyOf(...));
    }

    /**
     * The accounts of owners who still have to choose whether updates may use them: those that read the private
     * repository. A public one needs no account, so no key goes out then.
     *
     * @return list<string>
     */
    public function pendingAccountIds(): array
    {
        $accounts = $this->accountsWith(UpdateUse::NotRequested);

        if ($accounts->isEmpty() || $this->github->isPublic($this->repositoryName())) {
            return [];
        }

        return $accounts->filter($this->readsPrivateJournal(...))->pluck('id')->values()->all();
    }

    /**
     * The connected accounts of the owners with this choice on updates, the oldest first; none while GitHub is off.
     *
     * @param  UpdateUse  $use
     * @return Collection<int, IntegrationAccount>
     */
    private function accountsWith(UpdateUse $use): Collection
    {
        if ($this->switches->refusalFor(IntegrationManifestData::GITHUB)->isDefined()) {
            return new Collection();
        }

        foreach ($this->services->find(IntegrationManifestData::GITHUB) as $github) {
            return IntegrationAccount::query()
                ->approvedFor($github)
                ->forOwners($this->owners->ids())
                ->whereUpdateUse($use)
                ->oldest('number')
                ->get()
                ->toBase();
        }

        return new Collection();
    }

    /**
     * Whether the repository the journal comes from is private and GitHub lets the account read it.
     */
    private function readsPrivateJournal(IntegrationAccount $account): bool
    {
        return $this->github->canReadPrivate($this->keyOf($account), $this->repositoryName());
    }

    /**
     * The key the account keeps sealed.
     */
    private function keyOf(IntegrationAccount $account): string
    {
        return $this->credentials->open(KeyPermit::of($account), $this->github->host());
    }

    /**
     * The owner and the name of the repository the journal comes from.
     */
    private function repositoryName(): string
    {
        return Str::after($this->repository, 'github.com/');
    }
}
