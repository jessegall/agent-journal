<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Actors\ActorReference;
use Closure;
use App\Deprecated\Actors\Contracts\Actor;

/**
 * Makes an authenticated actor the one of this request, with the source of its authority, in one step, and forgets
 * both again when the request ends. Only the entry points use this, after their own credential or access checks passed.
 *
 * @deprecated
 */
interface CurrentActorSetter
{
    /**
     * Makes the actor, and the authority it acts under, the one the running request or job acts for.
     */
    public function set(Actor $actor, AuthoritySource $authority): void;

    /**
     * Forgets the actor once the request or job that acted for it ends.
     */
    public function clear(): void;

    /**
     * Runs the work as the actor under the authority, then gives back the actor held before, also when it throws.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ActorReference $actor, AuthoritySource $authority, Closure $work): mixed;
}
