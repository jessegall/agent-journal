<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Actors\ActorReference;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Optional;

/**
 * The owner's connected GitHub account for the Add project dialog, with the Integrations page to connect or change it.
 */
final readonly class GithubRepositoryAccounts implements RepositoryAccounts
{
    public function __construct(private GithubRepositories $repositories) {}

    public function reservedExports(ActorReference $owner, array $exports): array
    {
        return GithubImport::reservedExports($owner, $exports);
    }

    public function github(ActorReference $owner): RepositoryAccountData
    {
        $account = IntegrationAccount::findGithubOf($owner);
        $connectHref = route('integrations.list', absolute: false);

        if ($account === null) {
            $tokenAddress = route('integrations.github-token', absolute: false);
            $handoverAddress = route('integrations.github-handovers', absolute: false);

            return RepositoryAccountData::connectable($connectHref, $tokenAddress, $handoverAddress);
        }

        $importAddress = route('integrations.github-imports', absolute: false);

        $import = GithubImport::latestOf($owner);

        return RepositoryAccountData::connectedAs(
            $account->login,
            $connectHref,
            $importAddress,
            $import?->forProjects() ?? Optional::create(),
        );
    }

    public function githubRepositories(ActorReference $owner, RepositoryPageInput $input): RepositoryPageData
    {
        if (IntegrationAccount::findGithubOf($owner) === null) {
            return RepositoryPageData::none($input->page, $input->words);
        }

        return $this->repositories->page($owner, $input->page, $input->words);
    }
}
