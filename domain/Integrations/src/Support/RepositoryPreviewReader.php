<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Data\RepositoryPreviewData;

/**
 * Reads what a repository holds now with the token an account keeps sealed.
 */
final readonly class RepositoryPreviewReader
{
    public function __construct(
        private IntegrationSecretReader $credentials,
        private GithubClient $github,
    ) {}

    /**
     * The repository's branch and the commit at its tip, as GitHub gives them to the owner of the sealed token.
     */
    public function previewOf(string $tokenReference, string $owner, string $repository): RepositoryPreviewData
    {
        $token = $this->credentials->open($tokenReference, $owner);

        return $this->github->previewOf($token, $repository);
    }
}
