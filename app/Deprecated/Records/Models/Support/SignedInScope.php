<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models\Support;

use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Actors\Contracts\CurrentActor;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits assignments to requests where a user or an agent signed in, who each see every assignment; a request with
 * nobody or the system acting sees none. It asks for the actor on every query, so a worker never keeps an earlier
 * request's actor.
 *
 * @implements Scope<Model>
 *
 * @deprecated
 */
final readonly class SignedInScope implements Scope
{
    /**
     * @param  Closure(): CurrentActor  $actors
     * @param  Closure(): ActorVisibility  $visibility
     */
    public function __construct(private Closure $actors, private Closure $visibility) {}

    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $actors = ($this->actors)();

        if (! $actors->hasActor()) {
            $builder->whereKey([]);

            return;
        }

        ($this->visibility)()->ownedRecords($builder, function (): void {});
    }
}
