<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Bus\LockedRootRegistry;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Marks a command's property as a target: the id of a root, which the bus loads and locks, or the id of an actor, a list
 * of either, or an Option of one, which gives an Option of the record: none when no id is given or no record has it,
 * unless a given id must be found. The handle() parameter named for the property without its Id ending receives it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class Target implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * @param  class-string  $class  the root model's class, or the engine's Actor contract
     * @param  bool  $mustBeFound  whether an id given as an Option is refused when no record has it
     */
    public function __construct(
        public readonly string $class,
        public readonly bool $mustBeFound = false,
    ) {}

    /**
     * The class of the record a command's parameter stands for; none for one without a target, or with an actor as its
     * target.
     *
     * @param  ReflectedParameter  $parameter
     * @return Option<class-string<RootModel>>
     */
    public static function recordClassOf(ReflectedParameter $parameter): Option
    {
        return $parameter->findAttribute(self::class)->flatMap(
            static fn (self $target): Option => $target->recordClass(),
        );
    }

    /**
     * Whether a command's parameter stands for an actor, or a list of them.
     */
    public static function isActorAt(ReflectedParameter $parameter): bool
    {
        return $parameter->findAttribute(self::class)
            ->filter(static fn (self $target): bool => $target->class === Actor::class)
            ->isDefined();
    }

    /**
     * The name a page or a tool sends the id under.
     */
    public function argumentName(): string
    {
        return CommandBuilder::argumentOf($this->property->name());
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
     * The ids of the roots the property names in the command, by their class; empty for an actor and for an id left out.
     *
     * @param  Command  $command
     * @return array<class-string<RootModel>, list<string>>
     */
    public function rootIdsIn(Command $command): array
    {
        $ids = $this->idsIn($command);

        return $this->recordClass()
            ->filter(static fn (): bool => $ids !== [])
            ->map(static fn (string $class): array => [$class => $ids])
            ->getOrElse([]);
    }

    /**
     * The locked root or the actor the property's id stands for in the command, or a list of them for a list of ids.
     */
    public function targetIn(Command $command, LockedRootRegistry $roots, ActorResolver $actors): mixed
    {
        $value = $this->valueIn($command);

        if ($value instanceof Option) {
            return $value->flatMap($this->givenTargetOf($command, ?, $roots, $actors));
        }

        if (is_array($value)) {
            return array_map($this->targetOf($command, ?, $roots, $actors), $value);
        }

        return $this->targetOf($command, $value, $roots, $actors);
    }

    /**
     * The locked root or the actor an id given as an Option stands for; none when no record has it, which is refused when
     * it must be found.
     *
     * @param  Command  $command
     * @param  mixed  $id
     * @param  LockedRootRegistry  $roots
     * @param  ActorResolver  $actors
     * @return Option<object>
     *
     * @throws RecordMissing
     */
    private function givenTargetOf(
        Command $command,
        mixed $id,
        LockedRootRegistry $roots,
        ActorResolver $actors,
    ): Option {
        $target = $this->foundTargetOf($command, $id, $roots, $actors);

        if ($this->mustBeFound && $target->isEmpty()) {
            throw RecordMissing::of($this->class);
        }

        return $target;
    }

    /**
     * The locked root or the actor the id stands for; none when no record has the id.
     *
     * @param  Command  $command
     * @param  mixed  $id
     * @param  LockedRootRegistry  $roots
     * @param  ActorResolver  $actors
     * @return Option<object>
     */
    private function foundTargetOf(
        Command $command,
        mixed $id,
        LockedRootRegistry $roots,
        ActorResolver $actors,
    ): Option {
        if (Reflector::isStrictSubtype($this->class, RootModel::class)) {
            return $roots->find($this->class, (string) $id);
        }

        if (Reflector::matchesType($this->class, Actor::class)) {
            return $actors->findActor((string) $id);
        }

        throw TargetUnresolved::unknownType($command::class, $this->property->name(), $this->class);
    }

    /**
     * The locked root or the actor the id stands for.
     */
    private function targetOf(Command $command, mixed $id, LockedRootRegistry $roots, ActorResolver $actors): object
    {
        if (Reflector::isStrictSubtype($this->class, RootModel::class)) {
            return $roots->findOrFail($this->class, (string) $id);
        }

        if (Reflector::matchesType($this->class, Actor::class)) {
            return $actors->actorOf((string) $id);
        }

        throw TargetUnresolved::unknownType($command::class, $this->property->name(), $this->class);
    }
}
