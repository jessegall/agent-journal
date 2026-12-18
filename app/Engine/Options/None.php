<?php

declare(strict_types=1);

namespace App\Engine\Options;

use EmptyIterator;
use Exception;
use Override;
use PhpOption;

/**
 * The engine's Option with no value, as the library's None, that can be made with new, so a parameter can default to
 * it: Option $runId = new None().
 *
 * @extends Option<never>
 */
final class None extends Option
{
    /**
     * The empty Option, as the library's None::create() gives it.
     */
    public static function create(): self
    {
        return new self();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get()
    {
        return self::library()->get();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrElse($default)
    {
        return $default;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrCall($callable)
    {
        return $callable();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrThrow(Exception $ex)
    {
        return self::library()->getOrThrow($ex);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isEmpty(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isDefined(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function orElse(PhpOption\Option $else)
    {
        return Option::fromOption($else);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ifDefined($callable): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forAll($callable)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function map($callable)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function flatMap($callable)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter($callable)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filterNot($callable)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function select($value)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reject($value)
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getIterator(): EmptyIterator
    {
        return new EmptyIterator();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldLeft($initialValue, $callable)
    {
        return $initialValue;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldRight($initialValue, $callable)
    {
        return $initialValue;
    }

    /**
     * The library's empty Option, which refuses a value as Option's contract requires.
     *
     * @return PhpOption\None<never>
     */
    private static function library(): PhpOption\None
    {
        return PhpOption\None::create();
    }
}
