<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Option<list<string>>  $uniqueBy  the string fields that make one child of this class under one parent, an empty list for one per parent; none lets the state be pushed any number of times
     */
    public function __construct(
        public string $actorType,
        public string $name,
        public bool $isRoot = false,
        public Option $uniqueBy = new None(),
    ) {}
}
