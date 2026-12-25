<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\RepositoryPreviewReader;

/**
 * Judges a branch that is named with its owner, such as ada:main, which GitHub looks up among the forks of a repository.
 */
final readonly class ForkReader
{
    public function __construct(
        private ListedAccountReader $accounts,
        private ChatAccess $access,
        private RepositoryPreviewReader $repositories,
    ) {}

    /**
     * Refuses a branch of somebody whose fork the chats do not open to the account, or that cannot be found by the name of
     * the repository.
     *
     * @param  ContainerCaller  $caller
     * @param  IntegrationAccount  $account
     * @param  RepositoryAddress  $repository
     * @param  string  $branchOwner
     *
     * @throws IntegrationAccountRefused
     */
    public function assertOpens(
        ContainerCaller $caller,
        IntegrationAccount $account,
        RepositoryAddress $repository,
        string $branchOwner,
    ): void {
        if ($branchOwner === $repository->owner) {
            return;
        }

        $refused = IntegrationAccountRefused::notListed("{$branchOwner}/{$repository->name}");

        $fork = RepositoryAddress::on(IntegrationManifestData::GIT_HOST, "{$branchOwner}/{$repository->name}")
            ->getOrThrow($refused);

        if (! $this->accounts->opens($caller, $fork, $account)) {
            throw $refused;
        }

        $permit = $this->access->permitForRepository($caller, $fork->fullName(), $account->id);
        $origins = $this->repositories->originsOf($permit, $fork->fullName());

        if (! in_array($repository->fullName(), array_map(mb_strtolower(...), $origins), true)) {
            throw $refused;
        }
    }
}
