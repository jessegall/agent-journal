<?php

declare(strict_types=1);

namespace App\Engine\Options;

use ArrayIterator;
use Exception;
use Override;
use PhpOption;
use Traversable;

/**
 * The engine's Option that holds a value, as the library's Some; what it gives back is the engine's Some or None.
 *
 * @template-covariant T
 *
 * @extends Option<T>
 */
final class Some extends Option
{
    /**
     * @param  T  $value
     */
    public function __construct(private readonly mixed $value) {}

    /**
     * The Option that holds the value.
     *
     * @template U
     *
     * @param  U  $value
     * @return Some<U>
     */
    public static function create(mixed $value): self
    {
        return new self($value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get()
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrElse($default)
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrCall($callable)
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrThrow(Exception $ex)
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isEmpty(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isDefined(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function orElse(PhpOption\Option $else)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ifDefined($callable): void
    {
        $callable($this->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forAll($callable)
    {
        $callable($this->value);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function map($callable)
    {
        return new self($callable($this->value));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function flatMap($callable)
    {
        return Option::fromOption($callable($this->value));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter($callable)
    {
        if ($callable($this->value) === true) {
            return $this;
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filterNot($callable)
    {
        if ($callable($this->value) === false) {
            return $this;
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function select($value)
    {
        if ($this->value === $value) {
            return $this;
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reject($value)
    {
        if ($this->value === $value) {
            return new None();
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @return Traversable<int, T>
     */
    #[Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator([$this->value]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldLeft($initialValue, $callable)
    {
        return $callable($initialValue, $this->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldRight($initialValue, $callable)
    {
        return $callable($this->value, $initialValue);
    }
}
