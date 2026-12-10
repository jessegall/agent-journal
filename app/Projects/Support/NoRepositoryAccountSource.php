<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Actors\ActorReference;
use App\Bus\Command;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;
use App\Projects\Exceptions\ProjectFolderRefused;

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
