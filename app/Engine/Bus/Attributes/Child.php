<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Bus\Attributes\Concerns\AccessesCommandProperty;
use App\Engine\Bus\Command;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\ReflectedParameter;
use Attribute;

/**
 * Marks a command's property as the id of a child, which the bus finds and locks under the command's root target, or
 * under the target of the property it names. An Option of an id gives an Option of the child, none when either is none.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class Child implements PropertyAttribute
{
    use AccessesCommandProperty;

    /**
     * @param  class-string<ChildModel>  $class
     * @param  Option<string>  $under  the property whose target the child lives under; none for the root target
     */
    public function __construct(public readonly string $class, private readonly Option $under = new None()) {}

    /**
     * The class of the child a command's parameter stands for; none for one that names no child.
     *
     * @param  ReflectedParameter  $parameter
     * @return Option<class-string<ChildModel>>
     */
    public static function classOf(ReflectedParameter $parameter): Option
    {
        return $parameter->findAttribute(self::class)->map(static fn (self $child): string => $child->class);
    }

    /**
     * The ids of the children the property names in the command, by their class; empty for an id left out.
     *
     * @param  Command  $command
     * @return array<class-string<ChildModel>, list<string>>
     */
    public function childIdsIn(Command $command): array
    {
        $ids = $this->idsIn($command);

        if ($ids === []) {
            return [];
        }

        return [$this->class => $ids];
    }

    /**
     * The target the child lives under, from the command's targets by their property; none for the root target.
     *
     * @param  array<string, mixed>  $targets
     * @return Option<mixed>
     */
    public function parentIn(array $targets): Option
    {
        return $this->under->flatMap(Option::fromArraysValue($targets, ?));
    }

    /**
     * The child the property's id names under the root, loaded and locked; an Option of it for an Option of an id or
     * of the root.
     *
     * @param  Command  $command
     * @param  DomainModel|Option<DomainModel>  $root
     * @return ChildModel|Option<ChildModel>
     */
    public function childIn(Command $command, DomainModel|Option $root): ChildModel|Option
    {
        $value = $this->valueIn($command);

        if ($value instanceof Option || $root instanceof Option) {
            return $this->optionalChildIn(Option::ensure($root), Option::ensure($value));
        }

        return $this->class::findLockedUnder($root, $value);
    }

    /**
     * The child the id names under the root, when both are given.
     *
     * @param  Option<DomainModel>  $roots
     * @param  Option<string>  $ids
     * @return Option<ChildModel>
     */
    private function optionalChildIn(Option $roots = new None(), Option $ids = new None()): Option
    {
        foreach ($roots as $root) {
            foreach ($ids as $id) {
                return new Some($this->class::findLockedUnder($root, $id));
            }
        }

        return None::create();
    }
}
