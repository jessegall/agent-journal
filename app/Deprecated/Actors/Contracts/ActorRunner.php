<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Actors\ActorReference;
use Closure;

/**
 * Runs work under an authenticated actor and authority already captured by Core.
 *
 * @deprecated
 */
interface ActorRunner
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(ActorReference $actor, AuthoritySource $authority, Closure $work): mixed;
}
