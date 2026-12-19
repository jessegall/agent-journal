<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use Attribute;

/**
 * Marks the property a command holds its actor's id in; the bus binds that actor to the handle() parameter $actor.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class AuthenticatedActor implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * The actor the property's id stands for.
     */
    public function actorIn(Command $command, ActorResolver $actors): Actor
    {
        return $actors->actorOf((string) $this->valueIn($command));
    }
}
