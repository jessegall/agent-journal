<?php

declare(strict_types=1);

namespace App\Search;

use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ServedEnvironment;
use App\Search\Data\SearchOwner;
use App\Search\Enums\SearchSurface;
use App\Support\ActorReference;

/**
 * The owner of a search: who asks, from which session and surface, in the environment and project the request serves.
 */
final readonly class SearchOwnerService
{
    public function __construct(private ServedEnvironment $environment, private CurrentProject $projects) {}

    public function of(string $sessionId, ActorReference $actor, string $tool, SearchSurface $surface): SearchOwner
    {
        $environmentId = implode(',', $this->environment->environmentIds());

        return new SearchOwner(
            $sessionId,
            $actor,
            $environmentId,
            $this->projects->selection()->key(),
            $tool,
            $surface,
        );
    }
}
