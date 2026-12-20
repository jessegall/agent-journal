<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Requests\SetupRepositoryRequest;
use Domain\Integrations\Support\RepositoryPreviewReader;

/**
 * The preview of the repository the setup's picker chose, read from GitHub with the setup's account.
 */
final readonly class RepositoryPreviewResolver
{
    public function __construct(
        private SetupRepositoryRequest $request,
        private SetupGithubAccountResolver $setup,
        private RepositoryPreviewReader $previews,
    ) {}

    /**
     * The repository's branch and the commit at its tip, as GitHub answers now.
     */
    public function preview(): RepositoryPreviewData
    {
        $account = $this->setup->account();

        return $this->previews->previewOf(
            $account->githubReference(),
            $account->secretOwner(),
            $this->request->repository(),
        );
    }
}
