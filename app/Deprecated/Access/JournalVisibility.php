<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Actors\Contracts\ActorVisibilityProvider;
use App\Deprecated\Actors\Exceptions\CrossOwnerReadRefused;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * The journal itself, as the system or the engine, sees no ordinary content: an owned read keeps its owner scope, a
 * content read finds nothing, and a read across owners is refused.
 *
 * @deprecated
 */
final readonly class JournalVisibility implements ActorVisibilityProvider
{
    /**
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $ownerScope
     */
    public function ownedRead(Builder $query, string $ownerScope): void {}

    /**
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $scope
     */
    public function readAcrossOwners(Builder $query, string $scope): void
    {
        throw CrossOwnerReadRefused::forActor('journal');
    }

    public function canReadAcrossOwners(): bool
    {
        return false;
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  Closure(Builder<covariant Model>): void  $scope
     */
    public function ownedRecords(Builder $query, Closure $scope): void
    {
        $query->whereKey([]);
    }
}
