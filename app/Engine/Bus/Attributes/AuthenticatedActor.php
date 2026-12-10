<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Actors\Contracts\Actor;
use Attribute;

/**
 * Marks a command's property as the key of the actor it runs as. The entry that makes the command fills it with the
 * signed-in actor; the bus binds that actor to the handle() parameter $actor, refusing an actor of another kind than
 * the one given.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class AuthenticatedActor
{
    /**
     * @param  class-string<Actor>  $kind  the kind of actor the command takes
     */
    public function __construct(public string $kind = Actor::class) {}
}
