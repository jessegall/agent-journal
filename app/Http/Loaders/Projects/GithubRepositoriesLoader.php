<?php

declare(strict_types=1);

namespace App\Http\Loaders\Projects;

use App\Actors\Contracts\CurrentActor;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryPageData;
use App\Projects\Data\RepositoryPageInput;

/**
 * The repositories the owner can pick from in Add project: a page of those the connected GitHub account reads,
 * searched by name.
 */
final readonly class GithubRepositoriesLoader
{
    public function __construct(private RepositoryAccounts $accounts, private CurrentActor $actors) {}

    public function __invoke(RepositoryPageInput $input): RepositoryPageData
    {
        return $this->accounts->githubRepositories($this->actors->actor(), $input);
    }
}
