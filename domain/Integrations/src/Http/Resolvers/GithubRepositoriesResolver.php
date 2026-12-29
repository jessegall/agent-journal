<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Requests\GithubRepositoriesRequest;
use Domain\Integrations\Support\AccountRepositoryReader;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;
use Override;

/**
 * The repositories the setup's account reads whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<array{
 *     repositories: list<AccountRepositoryData>,
 *     isPending: bool,
 *     failure: string|null,
 *     note: string|null,
 * }>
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
     * @return array{
     *     repositories: list<AccountRepositoryData>,
     *     isPending: bool,
     *     failure: string|null,
     *     note: string|null,
     * }
     */
    #[Override]
    public function resolve(): array
    {
        $account = $this->setup->connectedAccount();

        try {
            $permit = $this->access->permitFor($this->current->actor(), $account);
            $repositories = $this->repositories->repositoriesOf($permit, $this->request->words());
            $isCutOff = $this->repositories->isCutOff($permit);

            return [
                'repositories' => $repositories->getOrElse([]),
                'isPending' => $repositories->isEmpty(),
                'failure' => null,
                'note' => $isCutOff ? RepositoryPickerData::cutOffNote() : null,
            ];
        } catch (DomainRefusal $refusal) {
            return [
                'repositories' => [],
                'isPending' => false,
                'failure' => $refusal->getMessage(),
                'note' => null,
            ];
        }
    }
}
