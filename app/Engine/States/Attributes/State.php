<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use Attribute;

/**
 * A state of an actor type: the name it is stored under, such as records.read-note, and whether it is the root every
 * actor of the type starts with.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class State
{
    /**
     * @param  class-string<Actor>|class-string<ActorType>  $actorType  the actors the state is for: a class of actor, or a type of actor
     * @param  string  $name
     * @param  bool  $isRoot
     * @param  bool  $isBesideParent  whether the state answers just before the state that pushed it, rather than on top
     * @param  list<string>|null  $uniqueBy  the string fields that make one child of this class under one parent; null
     *                                       lets the state be pushed any number of times, [] once per parent
     */
    public function __construct(
        public string $actorType,
        public string $name,
        public bool $isRoot = false,
        public bool $isBesideParent = false,
        public array|null $uniqueBy = null,
    ) {}
}
