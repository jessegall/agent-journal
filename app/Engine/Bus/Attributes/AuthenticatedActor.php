<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Bus\Exceptions\ActorRefused;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Marks a command's property as the id of the actor it runs as. The entry that makes the command fills it with the
 * signed-in actor; the bus binds that actor to the handle() parameter $actor, refusing an actor of another type than
 * the one given.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class AuthenticatedActor implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * @param  class-string<Actor>  $type  the type of actor the command takes
     */
    public function __construct(public readonly string $type = Actor::class) {}

    /**
     * The actor the property's id stands for, refused when it is not of the type.
     */
    public function actorIn(Command $command, ActorResolver $actors): Actor
    {
        $actor = $actors->actorOf((string) $this->valueIn($command));

        if (! Reflector::of($this->type)->isInstance($actor)) {
            throw ActorRefused::notOfType($command::class, $this->type);
        }

        return $actor;
    }
}
