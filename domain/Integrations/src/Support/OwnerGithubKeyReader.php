<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Opens the GitHub key of an owner of the journal, for the download of the journal's own private code.
 */
final readonly class OwnerGithubKeyReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private IntegrationSecretReader $credentials,
        private JournalOwners $owners,
    ) {}

    /**
     * The key of the account an owner connected last; none when no owner connected one.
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
     * The newest connected account of an owner with the service.
     *
     * @param  IntegrationManifestData  $github
     * @return Option<IntegrationAccount>
     */
    private function accountOf(IntegrationManifestData $github): Option
    {
        return IntegrationAccount::query()
            ->approvedFor($github)
            ->forOwners($this->owners->ids())
            ->newestNumberFirst()
            ->option();
    }

    /**
     * The key the account keeps sealed.
     */
    private function keyOf(IntegrationAccount $account): string
    {
        return $this->credentials->open($account->githubReference(), $account->secretOwner());
    }
}
