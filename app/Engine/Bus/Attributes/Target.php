<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Marks a command's property as a target: the id of a root, which the bus loads and locks, or the id of an actor, a list
 * of either, or an Option of one, which gives an Option of the record: none when no id is given or no record has it. The
 * handle() parameter named for the property without its Id ending receives it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class Target implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * @param  class-string  $class  the root model's class, or the engine's Actor contract
     */
    public function __construct(public readonly string $class) {}

    /**
     * The class of the record a command's parameter stands for; none for one without a target, or with an actor as its
     * target.
     *
     * @param  ReflectedParameter  $parameter
     * @return Option<class-string<RootModel>>
     */
    public static function recordClassOf(ReflectedParameter $parameter): Option
    {
        return $parameter->findAttribute(self::class)->flatMap(static fn (self $target): Option => $target->recordClass());
    }

    /**
     * The class of the record the property's id stands for; none for an actor.
     *
     * @return Option<class-string<RootModel>>
     */
    private function recordClass(): Option
    {
        if (Reflector::isStrictSubtype($this->class, RootModel::class)) {
            return new Some($this->class);
        }

        return None::create();
    }

    /**
     * The root or actor the property's id stands for in the command, or a list of them for a list of ids.
     */
    public function targetIn(Command $command, ActorResolver $actors): mixed
    {
        $value = $this->valueIn($command);

        if ($value instanceof Option) {
            return $value->flatMap(fn (mixed $id): Option => $this->foundTargetOf($command, $id, $actors));
        }

        if (is_array($value)) {
            return array_map(fn (mixed $id): object => $this->targetOf($command, $id, $actors), $value);
        }

        return $this->targetOf($command, $value, $actors);
    }

    /**
     * The root, loaded and locked, or the actor the id stands for; none when no record has the id.
     *
     * @param  Command  $command
     * @param  mixed  $id
     * @param  ActorResolver  $actors
     * @return Option<object>
     */
    private function foundTargetOf(Command $command, mixed $id, ActorResolver $actors): Option
    {
        if (Reflector::matchesType($this->class, Actor::class)) {
            return $actors->findActor((string) $id);
        }

        if (Reflector::isStrictSubtype($this->class, RootModel::class)) {
            return $this->class::findLocked((string) $id);
        }

        throw TargetUnresolved::unknownType($command::class, $this->property->name(), $this->class);
    }

    /**
     * The root, loaded and locked, or the actor the id stands for.
     */
    private function targetOf(Command $command, mixed $id, ActorResolver $actors): object
    {
        if (Reflector::matchesType($this->class, Actor::class)) {
            return $actors->actorOf((string) $id);
        }

        if (Reflector::isStrictSubtype($this->class, RootModel::class)) {
            return $this->class::findLockedOrFail((string) $id);
        }

        throw TargetUnresolved::unknownType($command::class, $this->property->name(), $this->class);
    }
}
