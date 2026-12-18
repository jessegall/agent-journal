<?php

declare(strict_types=1);

namespace App\Engine\Options;

use App\Casts\OptionCast;
use App\Engine\Options\Exceptions\OptionUnbound;
use ArrayAccess;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption;

/**
 * The engine's Option: the library's Option, whose makers give the engine's Some and None, so every Option the
 * journal makes is one of these.
 *
 * @template-covariant T
 *
 * @extends PhpOption\Option<T>
 */
abstract class Option extends PhpOption\Option implements Castable
{
    /**
     * The model column the Option was read from, which clear() empties; unset for an Option made anywhere else.
     */
    private ColumnBinding $column;

    /**
     * Binds the Option to the model column it was read from, so clear() can empty that column.
     */
    public function boundTo(Model $model, string $column): static
    {
        $this->column = new ColumnBinding($model, $column);

        return $this;
    }

    /**
     * Empties the model column the Option was read from; an Option made anywhere else refuses.
     */
    public function clear(): void
    {
        if (! isset($this->column)) {
            throw OptionUnbound::cannotClear();
        }

        $this->column->clear();
    }

    /**
     * The cast of a model column that holds an Option of the class: a Data read from and written as JSON, or an enum.
     *
     * @param  class-string  $class
     * @return string
     */
    public static function asCast(string $class): string
    {
        return self::class.':'.$class;
    }

    /**
     * The cast of a model column that holds an Option, of the Data or enum its first argument names when it names one.
     *
     * @param  array<int, string>  $arguments
     * @return OptionCast
     */
    #[Override]
    public static function castUsing(array $arguments): OptionCast
    {
        $dataClass = $arguments[0] ?? null;

        return new OptionCast($dataClass);
    }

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
        $isReadable = is_array($array) || $array instanceof ArrayAccess;

        if ($key === null || ! $isReadable || ! isset($array[$key])) {
            return new None();
        }

        return new Some($array[$key]);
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
