<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The actor a caller asks about.
 *
 * @deprecated
 */
final readonly class ActorSelection
{
    public function __construct(public ActorReference $actor) {}
}
