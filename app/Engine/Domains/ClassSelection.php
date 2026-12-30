<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use Closure;
use Throwable;

/**
 * Classes of the journal and its running domains, as a chain: each step keeps fewer of them and gives a new selection.
 *
 * @template-covariant T of object
 */
final class ClassSelection
{
    /**
     * The selections kept by an attribute, by its class.
     *
     * @var array<class-string, self<T>>
     */
    private array $marked = [];

    /**
     * The selections kept by an interface, by its name.
     *
     * @var array<class-string, self<object>>
     */
    private array $implementations = [];

    /**
     * The groups by the key an attribute gives, by the attribute and its field.
     *
     * @var array<string, array<string, self<T>>>
     */
    private array $groups = [];

    /**
     * The classes by the key their attribute gives in a field, kept per attribute and field.
     *
     * @var array<string, array<string, JournalClass<T>>>
     */
    private array $keyed = [];

    /**
     * @param  list<JournalClass<T>>  $classes
     */
    public function __construct(private readonly array $classes) {}

    /**
     * The classes of every selection, one after the other.
     *
     * @template TEach of object
     *
     * @param  self<TEach>  ...$selections
     * @return self<TEach>
     */
    public static function joined(self ...$selections): self
    {
        $classes = array_map(static fn (self $selection): array => $selection->classes, array_values($selections));

        return new self(array_merge(...$classes));
    }

    /**
     * Keeps the classes these owners name.
     *
     * @param  list<class-string<Domain>|JournalClass::ENGINE>  $owners
     * @return self<T>
     */
    public function ownedBy(array $owners): self
    {
        return $this->keeping(static fn (JournalClass $class): bool => in_array($class->owner, $owners, true));
    }

    /**
     * Keeps the classes the attribute stands on.
     *
     * @param  class-string  $attribute
     * @return self<T>
     */
    public function withAttribute(string $attribute): self
    {
        return $this->marked[$attribute] ??= $this->keeping(
            static fn (JournalClass $class): bool => $class->hasAttribute($attribute),
        );
    }

    /**
     * Keeps the classes of the interface.
     *
     * @template TContract of object
     *
     * @param  class-string<TContract>  $contract
     * @return self<T&TContract>
     */
    public function implementing(string $contract): self
    {
        /**
         * @var self<T&TContract> $kept
         */
        $kept = $this->implementations[$contract] ??= $this->keeping(
            static fn (JournalClass $class): bool => $class->is($contract),
        );

        return $kept;
    }

    /**
     * The classes by the key their attribute gives in the field, several under one key in their order.
     *
     * @param  class-string  $attribute
     * @param  string  $field  a public text of the attribute
     * @return array<string, self<T>>
     */
    public function groupedBy(string $attribute, string $field): array
    {
        return $this->groups["{$attribute}.{$field}"] ??= $this->groupsOf($attribute, $field);
    }

    /**
     * Each class by the key its attribute gives in the field; refused when two classes give one key.
     *
     * @param  class-string  $attribute
     * @param  string  $field  a public text of the attribute
     * @param  Closure(string, class-string, class-string): Throwable  $conflict  makes the refusal of the key with both classes
     * @return array<string, JournalClass<T>>
     */
    public function keyedBy(string $attribute, string $field, Closure $conflict): array
    {
        return $this->keyed["{$attribute}.{$field}"] ??= $this->keyedOnce($attribute, $field, $conflict);
    }

    /**
     * Each class with its owner and its attributes: the journal's own first, then in the order the domains start.
     *
     * @return list<JournalClass<T>>
     */
    public function all(): array
    {
        return $this->classes;
    }

    /**
     * The first class; none when nothing is left.
     *
     * @return Option<JournalClass<T>>
     */
    public function first(): Option
    {
        return Option::fromArraysValue($this->classes, 0);
    }

    /**
     * Makes the first of the classes; none when nothing is left.
     *
     * @return Option<T>
     */
    public function makeFirst(): Option
    {
        return $this->first()->map(static fn (JournalClass $class): object => $class->make());
    }

    /**
     * The name of each class.
     *
     * @return list<class-string<T>>
     */
    public function names(): array
    {
        return array_column($this->classes, 'name');
    }

    /**
     * What an object of each class gives, together in one list.
     *
     * @template TItem
     *
     * @param  Closure(T): list<TItem>  $items
     * @return list<TItem>
     */
    public function gather(Closure $items): array
    {
        return array_merge(...array_map($items, $this->make()));
    }

    /**
     * One object of each class, made by the container.
     *
     * @return list<T>
     */
    public function make(): array
    {
        return array_map(static fn (JournalClass $class): object => $class->make(), $this->classes);
    }

    /**
     * Each class by the key its attribute gives in the field, built once.
     *
     * @param  class-string  $attribute
     * @param  string  $field
     * @param  Closure(string, class-string, class-string): Throwable  $conflict
     * @return array<string, JournalClass<T>>
     */
    private function keyedOnce(string $attribute, string $field, Closure $conflict): array
    {
        $keyed = [];

        foreach ($this->groupedBy($attribute, $field) as $key => $group) {
            foreach (array_slice($group->names(), 1, 1) as $second) {
                throw $conflict($key, $group->names()[0], $second);
            }

            $keyed[$key] = $group->all()[0];
        }

        return $keyed;
    }

    /**
     * The classes by the key their attribute gives, worked out anew.
     *
     * @param  class-string  $attribute
     * @param  string  $field
     * @return array<string, self<T>>
     */
    private function groupsOf(string $attribute, string $field): array
    {
        $classes = [];

        foreach ($this->classes as $class) {
            $classes[$class->attribute($attribute)->{$field}][] = $class;
        }

        return array_map(static fn (array $group): self => new self($group), $classes);
    }

    /**
     * The selection with only the classes the test keeps.
     *
     * @param  Closure(JournalClass<T>): bool  $keeps
     * @return self<T>
     */
    private function keeping(Closure $keeps): self
    {
        return new self(array_values(array_filter($this->classes, $keeps)));
    }
}
