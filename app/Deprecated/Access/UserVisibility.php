<?php

declare(strict_types=1);

namespace App\Deprecated\Access;

use App\Deprecated\Actors\Contracts\ActorVisibilityProvider;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * A user the access policy let in may inspect every owner's rows, and reads them by default.
 *
 * @deprecated
 */
final readonly class UserVisibility implements ActorVisibilityProvider
{
    /**
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $ownerScope
     */
    public function ownedRead(Builder $query, string $ownerScope): void
    {
        $this->readAcrossOwners($query, $ownerScope);
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  class-string<Scope<Model>>  $scope
     */
    public function readAcrossOwners(Builder $query, string $scope): void
    {
        $query->withoutGlobalScope($scope);
    }

    public function canReadAcrossOwners(): bool
    {
        return true;
    }

    /**
     * A user reads every owner's records by default, so an owner's narrowing, such as an agent session's, leaves the
     * query whole.
     *
     * @param  Builder<covariant Model>  $query
     * @param  Closure(Builder<covariant Model>): void  $scope
     */
    public function ownedRecords(Builder $query, Closure $scope): void {}
}
