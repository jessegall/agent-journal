<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\RepositoryListingData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Requests\GithubRepositoriesRequest;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;
use Override;

/**
 * The repositories the setup's account reads whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<RepositoryListingData>
 */
final readonly class GithubRepositoriesResolver implements PageResolver
{
    public const string WORDS = 'words';

    public function __construct(
        private GithubRepositoriesRequest $request,
        private SetupGithubAccountResolver $setup,
        private AccountRepositoryReader $repositories,
        private UserAccess $access,
        private CurrentActor $current,
        private ProviderReadCache $reads,
    ) {}

    /**
     * The broadcasts after which the list of the setup's account is read.
     *
     * @return list<string>
     */
    public function events(): array
    {
        return $this->reads->eventsOf([$this->setup->connectedAccount()]);
    }

    /**
     * The repositories, or why GitHub did not list them, and a note once the account reads more than are listed.
     *
     * @return RepositoryListingData
     */
    #[Override]
    public function resolve(): RepositoryListingData
    {
        $account = $this->setup->connectedAccount();

        try {
            $permit = $this->access->permitFor($this->current->actor(), $account);
            $repositories = $this->repositories->repositoriesOf($permit, $this->request->words());
            $isCutOff = $this->repositories->isCutOff($permit);

            return RepositoryListingData::from([
                'repositories' => $repositories->getOrElse([]),
                'isPending' => $repositories->isEmpty(),
                'note' => Option::when($isCutOff, RepositoryPickerData::cutOffNote()),
            ]);
        } catch (DomainRefusal $refusal) {
            return RepositoryListingData::from([
                'repositories' => [],
                'isPending' => false,
                'failure' => $refusal->getMessage(),
            ]);
        }
    }
}
