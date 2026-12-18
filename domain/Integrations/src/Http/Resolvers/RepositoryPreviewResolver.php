<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Requests\SetupRepositoryRequest;
use Domain\Integrations\Support\GithubClient;
use Domain\Integrations\Support\IntegrationSecretReader;

/**
 * The preview of the repository the setup's picker chose, read from GitHub with the setup's account.
 */
final readonly class RepositoryPreviewResolver
{
    public function __construct(
        private SetupRepositoryRequest $request,
        private SetupGithubAccountResolver $setup,
        private IntegrationSecretReader $credentials,
        private GithubClient $github,
    ) {}

    /**
     * The repository's branch and the commit at its tip, as GitHub answers now.
     */
    public function preview(): RepositoryPreviewData
    {
        $account = $this->setup->account();
        $token = $this->credentials->open($account->githubReference(), $account->secretOwner());

        return $this->github->previewOf($token, $this->request->repository());
    }
}
