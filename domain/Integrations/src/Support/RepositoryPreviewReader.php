<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\RepositoryBranchData;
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
     * The branch of the repository, its default one when none is given, and the commit at its tip, as GitHub gives them to
     * the owner of the sealed token.
     *
     * @param  string  $tokenReference
     * @param  string  $owner
     * @param  string  $repository
     * @param  Option<string>  $branch
     * @return RepositoryPreviewData
     */
    public function previewOf(
        string $tokenReference,
        string $owner,
        string $repository,
        Option $branch = new None(),
    ): RepositoryPreviewData {
        $token = $this->credentials->open($tokenReference, $owner);

        return $this->github->previewOf($token, $repository, $branch);
    }

    /**
     * Every branch of the repository with the commit at its tip, as GitHub gives them to the owner of the sealed token.
     *
     * @param  string  $tokenReference
     * @param  string  $owner
     * @param  string  $repository
     * @return list<RepositoryBranchData>
     */
    public function branchesOf(string $tokenReference, string $owner, string $repository): array
    {
        $token = $this->credentials->open($tokenReference, $owner);

        return $this->github->branchesOf($token, $repository);
    }
}
