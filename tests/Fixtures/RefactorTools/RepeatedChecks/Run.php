<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RepeatedChecks;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Run extends Model
{
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->where('is_ended', false);
    }

    #[Scope]
    protected function working(Builder $query): void
    {
        $query->where('is_ended', '=', false)->whereExists(static fn ($presence) => $presence->from('presences'));
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_ended', false);
    }

    #[Scope]
    protected function ended(Builder $query): void
    {
        $query->where('is_ended', true);
    }

    #[Scope]
    protected function forOwner(Builder $query, string $ownerId): void
    {
        $query->where('owner_id', $ownerId);
    }

    #[Scope]
    protected function endedForOwner(Builder $query, string $owner): void
    {
        $query->forOwner($owner)->where('is_ended', true);
    }

    #[Scope]
    protected function openOfOwner(Builder $query, string $owner): void
    {
        $query->where('owner_id', $owner)->where('is_ended', false);
    }

    #[Scope]
    protected function endedOrOwned(Builder $query, string $owner): void
    {
        $query->where('is_ended', true)->orWhere('owner_id', $owner);
    }
}
