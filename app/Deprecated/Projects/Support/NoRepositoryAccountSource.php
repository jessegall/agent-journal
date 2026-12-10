<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;

/**
 * The answer while no domain connects repository accounts: none is connected and there is nowhere to connect one.
 *
 * @deprecated
 */
final readonly class NoRepositoryAccountSource implements RepositoryAccountSource
{
    public function reservedExports(ActorReference $owner, array $exports): array
    {
        return [];
    }

    public function github(ActorReference $owner): RepositoryAccountData
    {
        return RepositoryAccountData::unconnected();
    }

    public function githubRepositories(ActorReference $owner, RepositoryPageInput $input): RepositoryPageData
    {
        return RepositoryPageData::none($input->page, $input->words);
    }

    public function importRepository(string $repositoryId, string $fullName): Command
    {
        throw ProjectFolderRefused::repositoriesUnavailable();
    }
}
