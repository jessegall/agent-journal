<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Actors\ActorReference;
use App\Projects\Data\RepositoryAccountData;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;

/**
 * Whether an owner has an account connected that the journal reads repositories with, such as GitHub, and where to
 * connect one. Core answers that none is connected; the Integrations domain answers while it runs.
 */
interface RepositoryAccounts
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
}
