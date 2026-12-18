<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeForNames;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A model with a scope named of, one named for, and a getter whose name ends in of.
 */
final class Shelf extends Model
{
    public function labelOf(string $text): string
    {
        return $text;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRoom(Builder $query, string $roomId): void
    {
        $query->where('room_id', $roomId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forOwner(Builder $query, string $ownerId): void
    {
        $query->where('owner_id', $ownerId);
    }
}
