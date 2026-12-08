<?php

declare(strict_types=1);

namespace App\Actors\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The actor a caller asks about.
 */
final readonly class ActorSelection
{
    public function __construct(public ActorReference $actor) {}
}
