<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Enums\AttributeMatch;
use App\Engine\Reflection\Exceptions\AttributeMissing;
use Closure;
use ReflectionAttribute;
use App\Engine\Reflection\AttributeList;
use App\Engine\Reflection\AttributeOccurrence;
use App\Engine\Reflection\AttributeEntry;

/**
 * The attributes written on one declaration: every occurrence read once in PHP's order, and each selection by class
 * kept, so overlapping selections share the same occurrences and an empty selection is a kept answer too. A class's
 * attributes are its own; its parents' are not walked.
 *
 * @deprecated
 */
final class DeclarationAttributeList
{
    /**
     * @var list<AttributeOccurrence>
     */
    private array $occurrences;

    /**
     * Each selection made, by how it matches and the lowercase class it asked for.
     *
     * @var array<string, AttributeList<object>>
     */
    private array $selections = [];

    /**
     * @param  Closure(): list<ReflectionAttribute<object>>  $readAttributes  reads the declaration's attributes from PHP
     * @param  string  $label  what the declaration is in a sentence, such as class App\Thing
     */
    public function __construct(private readonly Closure $readAttributes, private readonly string $label) {}

    /**
     * The attributes of exactly this class.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeList<A>
     */
    public function attributes(string $type): AttributeList
    {
        return $this->selection(AttributeMatch::Exact, $type);
    }

    /**
     * The attributes of this class or of any class that extends or implements it.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeList<A>
     */
    public function attributesImplementing(string $type): AttributeList
    {
        return $this->selection(AttributeMatch::Implementing, $type);
    }

    /**
     * The first attribute of exactly this class, built.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return A
     *
     * @throws AttributeMissing
     */
    public function attribute(string $type): object
    {
        return $this->attributes($type)->first()->getOrThrow(AttributeMissing::on($this->label, $type));
    }

    /**
     * Whether an attribute of exactly this class is written, without building any.
     *
     * @param  class-string  $type
     */
    public function hasAttribute(string $type): bool
    {
        return $this->attributes($type)->count() > 0;
    }

    /**
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeList<A>
     */
    private function newSelection(AttributeMatch $match, string $type): AttributeList
    {
        $matching = array_filter(
            $this->occurrences(),
            fn (AttributeOccurrence $occurrence) => $match->selects($occurrence->name(), $type),
        );

        $entries = array_map(fn (AttributeOccurrence $occurrence) => new AttributeEntry($occurrence, $type), $matching);

        return new AttributeList(array_values($entries));
    }

    /**
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeList<A>
     */
    private function selection(AttributeMatch $match, string $type): AttributeList
    {
        $key = $match->value.':'.strtolower(ltrim($type, '\\'));

        $selection = $this->selections[$key] ??= $this->newSelection($match, $type);

        /**
         * A selection is kept only under the class it was made for.
         *
         * @var AttributeList<A> $selection
         */
        return $selection;
    }

    /**
     * @return list<AttributeOccurrence>
     */
    private function occurrences(): array
    {
        return $this->occurrences ??= array_map(
            $this->occurrenceOf(...),
            ($this->readAttributes)(),
        );
    }

    /**
     * @param  ReflectionAttribute<object>  $attribute
     */
    private function occurrenceOf(ReflectionAttribute $attribute): AttributeOccurrence
    {
        return new AttributeOccurrence(
            $attribute->getName(),
            fn () => $attribute->getArguments(),
            fn () => $attribute->newInstance(),
            $this->label,
        );
    }
}
