<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use App\Deprecated\Projects\Data\RepositoryPageData;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;

/**
 * Whether an owner has an account connected that the journal reads repositories with, such as GitHub, and where to
 * connect one. Core answers that none is connected; the Integrations domain answers while it runs.
 *
 * @deprecated
 */
interface RepositoryAccountSource
{
    /**
     * @param  list<string>  $exports
     * @return list<string>
     */
    public function reservedExports(ActorReference $owner, array $exports): array;

    /**
     * The GitHub account the repositories are reached through.
     */
    public function github(ActorReference $owner): RepositoryAccountData;

    /**
     * A page of the repositories the owner's GitHub account can read, those whose names hold the words; none while no
     * account is connected.
     */
    public function githubRepositories(ActorReference $owner, RepositoryPageInput $input): RepositoryPageData;

    /**
     * The command that clones a GitHub repository into a new project, for an action that yields it as one of its steps.
     *
     * @return Command<mixed>
     *
     * @throws ProjectFolderRefused when no repository service is on
     */
    public function importRepository(string $repositoryId, string $fullName): Command;
}
