<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Eloquent;

use App\Deprecated\Actors\Contracts\CurrentActor;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits the account records to a request with an actor: a request with nobody acting sees none. It asks on every
 * query, so a worker that serves many requests never keeps an earlier request's actor.
 *
 * @implements Scope<Model>
 *
 * @deprecated
 */
final readonly class AccountOwnerScope implements Scope
{
    /**
     * @param  Closure(): CurrentActor  $actors
     */
    public function __construct(private Closure $actors) {}

    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! ($this->actors)()->hasActor()) {
            $builder->whereKey([]);
        }
    }
}
