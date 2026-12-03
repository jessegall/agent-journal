<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryAccountData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * The owner's connected GitHub account for the Add project dialog, with the Integrations page to connect or change it.
 */
final readonly class GithubRepositoryAccounts implements RepositoryAccounts
{
    public function github(ActorReference $owner): RepositoryAccountData
    {
        $account = IntegrationAccount::githubOf($owner);
        $connectHref = route('integrations.list', absolute: false);

        if ($account === null) {
            $tokenAddress = route('integrations.github-token', absolute: false);
            $handoverAddress = route('integrations.github-handovers', absolute: false);

            return RepositoryAccountData::connectable($connectHref, $tokenAddress, $handoverAddress);
        }

        return RepositoryAccountData::connectedAs($account->login, $connectHref);
    }
}
