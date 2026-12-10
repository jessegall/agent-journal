<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\Actors\Contracts\Actor;
use Attribute;

/**
 * Marks a state as a root: put at the bottom of the stack of every actor of this type when it is made, never finished.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RootState
{
    /**
     * @param  class-string<Actor>  $actorType
     */
    public function __construct(public string $actorType) {}
}
