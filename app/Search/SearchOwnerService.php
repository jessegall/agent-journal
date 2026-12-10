<?php

declare(strict_types=1);

namespace App\Search;

use App\Actors\ActorReference;
use App\Projects\Contracts\CurrentProject;
use App\Search\Dtos\SearchOwner;
use App\Search\Enums\SearchSurface;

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
