<?php

declare(strict_types=1);

namespace App\Engine\Options;

use ArrayAccess;
use Override;
use PhpOption;
use Traversable;

/**
 * The engine's Option: the library's Option, whose makers give the engine's Some and None, so every Option the
 * journal makes is one of these.
 *
 * @template-covariant T
 *
 * @extends PhpOption\Option<T>
 */
abstract class Option extends PhpOption\Option
{
    /**
     * The default of an empty Option column in a model's $attributes, where PHP takes no new None().
     */
    public const string NONE = None::class;

    /**
     * Whether the value is an empty Option, the engine's or the library's.
     */
    public static function isNone(mixed $value): bool
    {
        return $value instanceof PhpOption\Option && $value->isEmpty();
    }

    /**
     * {@inheritDoc}
     *
     * @template S
     *
     * @param  S  $value
     * @param  mixed  $noneValue
     * @return ($noneValue is null ? Option<(S is null ? never : S)> : Option<S>)
     */
    #[Override]
    public static function fromValue($value, $noneValue = null)
    {
        if ($value === $noneValue) {
            return new None();
        }

        return new Some($value);
    }

    /**
     * {@inheritDoc}
     *
     * @template K of array-key
     * @template S
     *
     * @param  array<K, S>|ArrayAccess<K, S>|null  $array
     * @param  K|null  $key
     * @return Option<S>
     */
    #[Override]
    public static function fromArraysValue($array, $key)
    {
        if ($key === null || ! isset($array[$key])) {
            return new None();
        }

        return new Some($array[$key]);
    }

    /**
     * The Option of a value, empty when it is null or a text without characters.
     *
     * @template S
     *
     * @param  S|null  $text
     * @return Option<S>
     */
    public static function fromText(mixed $text): self
    {
        return self::fromValue($text)->filter(self::hasCharacters(...));
    }

    /**
     * The Option of the text an array holds at the key, empty when the key is missing or its text has no characters.
     *
     * @param  array<array-key, mixed>|ArrayAccess<array-key, mixed>|null  $array
     * @param  array-key|null  $key
     * @return Option<mixed>
     */
    public static function fromArraysText($array, $key): self
    {
        return self::fromArraysValue($array, $key)->filter(self::hasCharacters(...));
    }

    /**
     * {@inheritDoc}
     *
     * @param  mixed  $value
     * @param  mixed  $noneValue
     * @return Option<mixed>
     */
    #[Override]
    public static function ensure($value, $noneValue = null)
    {
        if ($value instanceof PhpOption\Option) {
            return self::fromOption($value);
        }

        return self::fromValue($value, $noneValue);
    }

    /**
     * Whether the other Option holds the same value, or is empty as this one is.
     *
     * @param  PhpOption\Option<mixed>  $other
     * @return bool
     */
    public function isSameAs(PhpOption\Option $other = new None()): bool
    {
        if ($this->isEmpty()) {
            return $other->isEmpty();
        }

        return $other->isDefined() && $other->get() === $this->get();
    }

    /**
     * Whether the value is anything but a text without characters.
     */
    private static function hasCharacters(mixed $value): bool
    {
        return ! is_string($value) || strlen($value) > 0;
    }

    /**
     * The engine's Option of the same value as the given one, which may be the library's.
     *
     * @template S
     *
     * @param  PhpOption\Option<S>  $option
     * @return Option<S>
     */
    public static function fromOption(PhpOption\Option $option = new None()): self
    {
        if ($option instanceof self) {
            return $option;
        }

        if ($option->isDefined()) {
            return new Some($option->get());
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     *
     * @template S
     *
     * @param  PhpOption\Option<S>  $else
     * @return Option<T|S>
     */
    #[Override]
    abstract public function orElse(PhpOption\Option $else);

    /**
     * The value alone, or nothing when there is none.
     *
     * @return Traversable<int, T>
     */
    #[Override]
    abstract public function getIterator(): Traversable;

    /**
     * {@inheritDoc}
     *
     * @param  callable(T): mixed  $callable
     * @return Option<T>
     */
    #[Override]
    abstract public function forAll($callable);

    /**
     * {@inheritDoc}
     *
     * @template S
     *
     * @param  callable(T): S  $callable
     * @return Option<S>
     */
    #[Override]
    abstract public function map($callable);

    /**
     * {@inheritDoc}
     *
     * @template S
     *
     * @param  callable(T): PhpOption\Option<S>  $callable
     * @return Option<S>
     */
    #[Override]
    abstract public function flatMap($callable);

    /**
     * {@inheritDoc}
     *
     * @param  callable(T): bool  $callable
     * @return Option<T>
     */
    #[Override]
    abstract public function filter($callable);

    /**
     * {@inheritDoc}
     *
     * @param  callable(T): bool  $callable
     * @return Option<T>
     */
    #[Override]
    abstract public function filterNot($callable);

    /**
     * {@inheritDoc}
     *
     * @param  mixed  $value
     * @return Option<T>
     */
    #[Override]
    abstract public function select($value);

    /**
     * {@inheritDoc}
     *
     * @param  mixed  $value
     * @return Option<T>
     */
    #[Override]
    abstract public function reject($value);
}
