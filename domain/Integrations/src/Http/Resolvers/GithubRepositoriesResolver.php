<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Http\Requests\GithubRepositoriesRequest;
use Domain\Integrations\Support\GithubRepositoryReader;
use Override;

/**
 * The repositories the setup's account reads whose names hold the words a partial reload sends.
 *
 * @implements PageResolver<array{repositories: list<GithubRepositoryData>, failure: string|null}>
 */
final readonly class GithubRepositoriesResolver implements PageResolver
{
    /**
     * The words.
     */
    public const string WORDS = 'words';

    public function __construct(
        private GithubRepositoriesRequest $request,
        private SetupGithubAccountResolver $setup,
        private GithubRepositoryReader $repositories,
    ) {}

    /**
     * The repositories, or why GitHub did not list them.
     *
     * @return array{repositories: list<GithubRepositoryData>, failure: string|null}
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

            return [
                'repositories' => $repositories,
                'failure' => null,
            ];
        } catch (DomainRefusal $refusal) {
            return [
                'repositories' => [],
                'failure' => $refusal->getMessage(),
            ];
        }
    }
}
