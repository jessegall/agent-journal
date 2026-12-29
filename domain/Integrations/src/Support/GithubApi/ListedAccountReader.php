<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Jobs\RequestRefusedRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\GitAccountReader;
use Domain\Integrations\Support\RepositoryPreviewReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Finds the account an agent reaches repositories with whose chats open those alone.
 */
#[Scoped]
final readonly class ListedAccountReader
{
    public function __construct(
        private GitAccountReader $accounts,
        private ChatAccess $access,
        private RepositoryPreviewReader $previews,
        private Dispatcher $jobs,
    ) {}

    /**
     * The first account that every chat of the turn opens each of the repositories to and that reaches them; the first
     * of them when there is one alone. Users who can allow a repository get a request for it.
     *
     * @param  ContainerCaller  $caller
     * @param  non-empty-list<RepositoryAddress>  $repositories
     * @return IntegrationAccount
     *
     * @throws IntegrationAccountRefused when there is none
     */
    public function accountFor(ContainerCaller $caller, array $repositories): IntegrationAccount
    {
        $accounts = $this->accountsOf($caller, $repositories[0]);

        foreach (array_slice($repositories, 1) as $repository) {
            $ids = array_column($this->accountsOf($caller, $repository), 'id');

            $accounts = array_filter($accounts, static fn (IntegrationAccount $account): bool => in_array(
                $account->id,
                $ids,
                true,
            ));
        }

        return $this->firstAmong($accounts, $caller, $repositories[0])
            ->getOrThrow(IntegrationAccountRefused::notListed($repositories[0]->fullName()));
    }

    /**
     * The one account there is, or the first that reaches the repository.
     *
     * @param  array<int, IntegrationAccount>  $accounts
     * @param  ContainerCaller  $caller
     * @param  RepositoryAddress  $repository
     * @return Option<IntegrationAccount>
     */
    private function firstAmong(array $accounts, ContainerCaller $caller, RepositoryAddress $repository): Option
    {
        if (count($accounts) === 1) {
            return Option::fromValue(array_first($accounts));
        }

        return Option::fromValue(array_find($accounts, $this->reaches($caller, $repository, ?)));
    }

    /**
     * Whether every chat of the turn opens the repository to the account.
     */
    public function opens(ContainerCaller $caller, RepositoryAddress $repository, string $accountId): bool
    {
        return $this->accounts->accountsFor($caller, $repository)->find($accountId)->isDefined();
    }

    /**
     * The accounts the chats open the repository to.
     *
     * @param  ContainerCaller  $caller
     * @param  RepositoryAddress  $repository
     * @return non-empty-list<IntegrationAccount>
     *
     * @throws IntegrationAccountRefused when there is none
     */
    private function accountsOf(ContainerCaller $caller, RepositoryAddress $repository): array
    {
        $choice = $this->accounts->accountsFor($caller, $repository);

        if ($choice->closedInboxIds !== []) {
            $this->jobs->dispatch(
                new RequestRefusedRepository($caller->actorId, $choice->closedInboxIds, $repository->displayName()),
            );
        }

        if ($choice->accounts === []) {
            throw $choice->refusal->getOrElse(IntegrationAccountRefused::notChosen());
        }

        return $choice->accounts;
    }

    /**
     * Whether GitHub shows the repository to the account.
     */
    private function reaches(ContainerCaller $caller, RepositoryAddress $repository, IntegrationAccount $account): bool
    {
        return $this->rightsOf($caller, $repository, $account)->isDefined();
    }

    /**
     * What the account may do with the repository; none for one whose login no longer works too.
     *
     * @param  ContainerCaller  $caller
     * @param  RepositoryAddress  $repository
     * @param  IntegrationAccount  $account
     * @return Option<RepositoryRights>
     */
    private function rightsOf(
        ContainerCaller $caller,
        RepositoryAddress $repository,
        IntegrationAccount $account,
    ): Option {
        try {
            $permit = $this->access->permitForRepository($caller, $repository, $account->id);

            return $this->previews->rightsOf($permit, $repository->fullName());
        } catch (IntegrationAccountRefused $refused) {
            report($refused);

            return new None();
        }
    }
}
