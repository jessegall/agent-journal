<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Actors\ActorReference;

/**
 * Who the running entry is signed in as, the entry value behind authentication.actor.
 *
 * @deprecated
 */
final readonly class Authentication
{
    public function __construct(public ActorReference $actor) {}
}
