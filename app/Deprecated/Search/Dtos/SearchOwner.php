<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Search\Enums\SearchSurface;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Whom a search belongs to: the authenticated session, the actor, the project selection's key, the tool and the
 * surface. A handle opens only for the same owner on every replay.
 *
 * @deprecated
 */
final class SearchOwner extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $sessionId,
        public readonly ActorReference $actor,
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
            $this->projectKey,
            $this->tool,
            $this->surface->value,
        ]);
    }

    /**
     * The principal the active-search limit counts per.
     */
    public function principal(): string
    {
        return hash('sha256', implode("\n", [$this->actor->type, $this->actor->id]));
    }
}
