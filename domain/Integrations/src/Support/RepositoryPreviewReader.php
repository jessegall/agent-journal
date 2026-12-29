<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\RepositoryBranchData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\RepositoryRights;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a repository holds now with the token an account keeps sealed.
 */
#[Scoped]
final readonly class RepositoryPreviewReader
{
    public function __construct(
        private IntegrationSecretReader $credentials,
        private GithubClient $github,
    ) {}

    /**
     * The branch of the repository, its default one when none is given, and the commit at its tip, as GitHub gives them to
     * the account of the permit.
     *
     * @param  KeyPermit  $permit
     * @param  string  $repository
     * @param  Option<string>  $branch
     * @return RepositoryPreviewData
     */
    public function previewOf(
        KeyPermit $permit,
        string $repository,
        Option $branch = new None(),
    ): RepositoryPreviewData {
        $token = $this->credentials->open($permit, $this->github->host());

        return $this->github->previewOf($token, $repository, $branch);
    }

    /**
     * What the account of the permit may do with the repository; none when GitHub does not show it to that account.
     *
     * @param  KeyPermit  $permit
     * @param  string  $repository
     * @return Option<RepositoryRights>
     */
    public function rightsOf(KeyPermit $permit, string $repository): Option
    {
        return $this->github->rightsOf($this->credentials->open($permit, $this->github->host()), $repository);
    }

    /**
     * The repositories this one is a fork of, as GitHub gives them to the account of the permit.
     *
     * @param  KeyPermit  $permit
     * @param  string  $repository
     * @return list<string>
     */
    public function originsOf(KeyPermit $permit, string $repository): array
    {
        return $this->github->originsOf($this->credentials->open($permit, $this->github->host()), $repository);
    }

    /**
     * Every branch of the repository with the commit at its tip, as GitHub gives them to the account of the permit.
     *
     * @param  KeyPermit  $permit
     * @param  string  $repository
     * @return list<RepositoryBranchData>
     */
    public function branchesOf(KeyPermit $permit, string $repository): array
    {
        $token = $this->credentials->open($permit, $this->github->host());

        return $this->github->branchesOf($token, $repository);
    }
}
