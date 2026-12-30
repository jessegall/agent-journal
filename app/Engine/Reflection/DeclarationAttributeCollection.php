<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\PropertyAttribute;
use App\Engine\Reflection\Enums\AttributeMatch;
use App\Engine\Reflection\Exceptions\AttributeMissing;
use Closure;
use ReflectionAttribute;

/**
 * The attributes written on one declaration, read once in PHP's order, with each selection by class stored, so
 * overlapping selections share the same occurrences. A class's attributes are its own; its parents' are not read.
 */
final class DeclarationAttributeCollection
{
    /**
     * @var list<DeclaredAttribute>
     */
    private array $occurrences;

    /**
     * Each selection made, by how it matches and the lowercase class it names.
     *
     * @var array<string, AttributeCollection<object>>
     */
    private array $selections = [];

    /**
     * @param  Closure(): list<ReflectionAttribute<object>>  $readAttributes  reads the declaration's attributes from PHP
     * @param  string  $label  what the declaration is in a sentence, such as class App\Thing
     * @param  Option<ReflectedProperty>  $property  the property the attributes are written on; none for another declaration
     */
    public function __construct(
        private readonly Closure $readAttributes,
        private readonly string $label,
        private readonly Option $property = new None(),
    ) {}

    /**
     * The attributes of exactly this class.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    public function attributes(string $type): AttributeCollection
    {
        return $this->selection(AttributeMatch::Exact, $type);
    }

    /**
     * The attributes of this class or of any class that extends or implements it.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    public function attributesImplementing(string $type): AttributeCollection
    {
        return $this->selection(AttributeMatch::Implementing, $type);
    }

    /**
     * The first attribute of this class or of one that extends or implements it, built; none when it carries none.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return Option<A>
     */
    public function findImplementing(string $type): Option
    {
        return $this->attributesImplementing($type)->first();
    }

    /**
     * The first attribute of exactly this class, built; none when the declaration carries none.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return Option<A>
     */
    public function findAttribute(string $type): Option
    {
        return $this->attributes($type)->first();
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
        foreach ($this->findAttribute($type) as $attribute) {
            return $attribute;
        }

        throw AttributeMissing::on($this->label, $type);
    }

    /**
     * Whether an attribute of exactly this class is written, without building any.
     *
     * @param  class-string  $type
     * @return bool
     */
    public function hasAttribute(string $type): bool
    {
        return $this->attributes($type)->count() > 0;
    }

    /**
     * Builds the entries that match the type in the given way.
     *
     * @template A of object
     *
     * @param  AttributeMatch  $match
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    private function newSelection(AttributeMatch $match, string $type): AttributeCollection
    {
        $matching = array_filter(
            $this->occurrences(),
            fn (DeclaredAttribute $occurrence) => $match->selects($occurrence->name(), $type),
        );

        $entries = array_map(
            fn (DeclaredAttribute $occurrence) => new SelectedAttribute($occurrence, $type),
            $matching,
        );

        return new AttributeCollection(array_values($entries));
    }

    /**
     * The entries of the declaration that match the type, kept once for each way of matching.
     *
     * @template A of object
     *
     * @param  AttributeMatch  $match
     * @param  class-string<A>  $type
     * @return AttributeCollection<A>
     */
    private function selection(AttributeMatch $match, string $type): AttributeCollection
    {
        $key = $match->value.':'.strtolower(ltrim($type, '\\'));

        $selection = $this->selections[$key] ??= $this->newSelection($match, $type);

        /**
         * A selection is stored only under the class it was made for.
         *
         * @var AttributeCollection<A> $selection
         */
        return $selection;
    }

    /**
     * The attributes the declaration carries, read once.
     *
     * @return list<DeclaredAttribute>
     */
    private function occurrences(): array
    {
        return $this->occurrences ??= array_map(
            $this->occurrenceOf(...),
            ($this->readAttributes)(),
        );
    }

    /**
     * Makes the occurrence of one attribute the declaration carries.
     *
     * @param  ReflectionAttribute<object>  $attribute
     * @return DeclaredAttribute
     */
    private function occurrenceOf(ReflectionAttribute $attribute): DeclaredAttribute
    {
        return new DeclaredAttribute(
            $attribute->getName(),
            fn () => $attribute->getArguments(),
            fn () => $this->boundToProperty($attribute->newInstance()),
            $this->label,
        );
    }

    /**
     * The attribute, handed the property it is written on when it needs it.
     */
    private function boundToProperty(object $attribute): object
    {
        if (! $attribute instanceof PropertyAttribute) {
            return $attribute;
        }

        foreach ($this->property as $property) {
            return $attribute->onProperty($property);
        }

        return $attribute;
    }
}
