<?php

declare(strict_types=1);

namespace App\Engine\Options;

use ArrayAccess;
use Closure;
use JsonSerializable;
use Override;
use PhpOption;
use Spatie\LaravelData\Optional;
use Traversable;

/**
 * The engine's Option: the library's Option, whose makers give the engine's Some and None, so every Option the
 * journal makes is one of these. In JSON it is its value, or null for none.
 *
 * @template-covariant T
 *
 * @extends PhpOption\Option<T>
 */
abstract class Option extends PhpOption\Option implements JsonSerializable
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
     * The Option of the value, empty when it is the none value, a text without characters or an empty list.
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
        if ($value === $noneValue || self::isBlank($value)) {
            return new None();
        }

        return new Some($value);
    }

    /**
     * The Option of a value a request may leave out, empty when it did.
     *
     * @template S
     *
     * @param  S|Optional|null  $value
     * @return Option<S>
     */
    public static function given(mixed $value): self
    {
        if ($value === null || $value instanceof Optional) {
            return new None();
        }

        return new Some($value);
    }

    /**
     * The Option of the value the array holds at the key, empty when the key is missing or its value is empty.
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
        if ($key === null) {
            return new None();
        }

        return self::fromValue($array[$key] ?? null);
    }

    /**
     * The Option of the value while it is present, empty while it is not; a closure is called for its value only while it
     * is present.
     *
     * @template S
     *
     * @param  bool  $isPresent
     * @param  S|Closure(): S  $value
     * @return Option<S>
     */
    public static function when(bool $isPresent, mixed $value): self
    {
        if (! $isPresent) {
            return new None();
        }

        return new Some(value($value));
    }

    /**
     * {@inheritDoc}
     *
     * @template S
     *
     * @param  S|PhpOption\Option<S>|null  $value
     * @param  mixed  $noneValue
     * @return Option<S>
     */
    #[Override]
    public static function ensure($value, $noneValue = null)
    {
        return self::fromValue(self::plainValueOf($value), $noneValue);
    }

    /**
     * The value for JSON, such as in the answer of a tool; null for none.
     */
    #[Override]
    public function jsonSerialize(): mixed
    {
        return $this->getOrElse(null);
    }

    /**
     * What a value holds when it is an Option, or null for none; any other value as it is.
     */
    public static function plainValueOf(mixed $value): mixed
    {
        if ($value instanceof PhpOption\Option) {
            return $value->getOrElse(null);
        }

        return $value;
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
     * Whether the value is a text without characters or an empty list.
     */
    private static function isBlank(mixed $value): bool
    {
        $isBlankText = is_string($value) && strlen($value) === 0;

        return $isBlankText || $value === [];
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
