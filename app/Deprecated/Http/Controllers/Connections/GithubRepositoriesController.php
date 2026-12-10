<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\RepositoryPageInput;
use Illuminate\Http\JsonResponse;

/**
 * The repositories Add project offers to pick from: a page of those the connected GitHub account reads, searched by
 * name. It is read from every place Add project opens, so it is a read of its own, not a page's prop.
 *
 * @deprecated
 */
final readonly class GithubRepositoriesController
{
    public function __construct(private RepositoryAccountSource $accounts, private CurrentActor $actors) {}

    public function __invoke(RepositoryPageInput $input): JsonResponse
    {
        return new JsonResponse($this->accounts->githubRepositories($this->actors->actor(), $input));
    }
}
