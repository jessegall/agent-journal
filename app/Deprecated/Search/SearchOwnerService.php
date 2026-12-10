<?php

declare(strict_types=1);

namespace App\Deprecated\Search;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Search\Dtos\SearchOwner;
use App\Deprecated\Search\Enums\SearchSurface;

/**
 * The owner of a search: who asks, from which session and surface, in the project the request serves.
 *
 * @deprecated
 */
final readonly class SearchOwnerService
{
    public function __construct(private CurrentProject $projects) {}

    public function of(string $sessionId, ActorReference $actor, string $tool, SearchSurface $surface): SearchOwner
    {
        return new SearchOwner(
            $sessionId,
            $actor,
            $this->projects->selection()->key(),
            $tool,
            $surface,
        );
    }
}
