<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Requests\GithubRepositoriesRequest;
use Domain\Integrations\Support\GithubRepositoryReader;
use Override;

/**
 * The repositories the setup's account reads whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<array{repositories: list<GithubRepositoryData>, failure: string|null, note: string|null}>
 */
final readonly class GithubRepositoriesResolver implements PageResolver
{
    public const string WORDS = 'words';

    public function __construct(
        private GithubRepositoriesRequest $request,
        private SetupGithubAccountResolver $setup,
        private GithubRepositoryReader $repositories,
    ) {}

    /**
     * The repositories, or why GitHub did not list them, and a note once the account reads more than are listed.
     *
     * @return array{repositories: list<GithubRepositoryData>, failure: string|null, note: string|null}
     */
    #[Override]
    public function resolve(): array
    {
        $account = $this->setup->connectedAccount();

        try {
            $repositories = $this->repositories->repositoriesOf(
                $account->githubReference(),
                $account->secretOwner(),
                $this->request->words(),
            );

            $isCutOff = $this->repositories->isCutOff($account->githubReference(), $account->secretOwner());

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
