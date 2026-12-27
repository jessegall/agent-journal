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
use Domain\Integrations\Support\UserAccess;
use Override;

/**
 * The repositories the setup's account reads whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<array{repositories: list<AccountRepositoryData>, failure: string|null, note: string|null}>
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
    ) {}

    /**
     * The repositories, or why GitHub did not list them, and a note once the account reads more than are listed.
     *
     * @return array{repositories: list<AccountRepositoryData>, failure: string|null, note: string|null}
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
                'repositories' => $repositories,
                'failure' => null,
                'note' => $isCutOff ? RepositoryPickerData::cutOffNote() : null,
            ];
        } catch (DomainRefusal $refusal) {
            return [
                'repositories' => [],
                'failure' => $refusal->getMessage(),
                'note' => null,
            ];
        }
    }
}
