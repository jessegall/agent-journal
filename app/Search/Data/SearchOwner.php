<?php

declare(strict_types=1);

namespace App\Search\Data;

use App\Search\Enums\SearchSurface;
use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * Whom a search belongs to: the authenticated session, the actor, the environment, the project selection's key, the
 * tool and the surface. A handle opens only for the same owner on every replay.
 */
final class SearchOwner extends Dto
{
    public function __construct(
        public readonly string $sessionId,
        public readonly ActorReference $actor,
        public readonly string $environmentId,
        public readonly string $projectKey,
        public readonly string $tool,
        public readonly SearchSurface $surface,
    ) {}

    /**
     * Every part of the binding in one string, which the handle's signature covers.
     */
    public function binding(): string
    {
        return implode("\n", [
            $this->sessionId,
            $this->actor->type,
            $this->actor->id,
            $this->environmentId,
            $this->projectKey,
            $this->tool,
            $this->surface->value,
        ]);
    }

    /**
     * The principal and environment the active-search limit counts per.
     */
    public function principal(): string
    {
        return hash('sha256', implode("\n", [$this->actor->type, $this->actor->id, $this->environmentId]));
    }
}
