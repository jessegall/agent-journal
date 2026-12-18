<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Secrets\Exceptions\SecretUnreadable;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Http\Requests\GithubRepositoriesRequest;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationSecretReader;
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
        private IntegrationSecretReader $credentials,
        private GithubClient $github,
    ) {}

    /**
     * The repositories, or why GitHub did not list them.
     *
     * @return array{repositories: list<GithubRepositoryData>, failure: string|null}
     */
    #[Override]
    public function resolve(): array
    {
        $account = $this->setup->account();
        $words = $this->request->words();

        try {
            $token = $this->credentials->open($account->githubReference(), $account->secretOwner());

            return [
                'repositories' => $this->github->repositoriesOf($token, $words),
                'failure' => null,
            ];
        } catch (RepositoryImportRefused|SecretUnreadable $refusal) {
            return [
                'repositories' => [],
                'failure' => $refusal->getMessage(),
            ];
        }
    }
}
