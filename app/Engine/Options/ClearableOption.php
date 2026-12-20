<?php

declare(strict_types=1);

namespace App\Engine\Options;

use App\Casts\OptionCast;
use Exception;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption;
use Spatie\LaravelData\Data;
use Traversable;

/**
 * The Option a model column gives when it casts to ClearableOption: its value, and clear(), which empties that column.
 * Only a model names it; every other Option cannot be cleared.
 *
 * @template-covariant T
 *
 * @extends Option<T>
 */
final class ClearableOption extends Option implements Castable
{
    /**
     * @param  Model  $model
     * @param  string  $column
     * @param  Option<T>  $option  the value the column holds
     */
    public function __construct(
        private readonly Model $model,
        private readonly string $column,
        private readonly Option $option = new None(),
    ) {}

    /**
     * The cast of a model column that holds a clearable Option of the class: a Data read from and written as JSON, or
     * an enum.
     *
     * @param  class-string  $class
     * @return string
     */
    public static function asCast(string $class): string
    {
        return self::class.':'.$class;
    }

    /**
     * The cast of a model column that holds a clearable Option, of the Data or enum its first argument names.
     *
     * @param  array<int, string>  $arguments
     * @return OptionCast
     */
    #[Override]
    public static function castUsing(array $arguments): OptionCast
    {
        /**
         * @var class-string<Data>|null $dataClass
         */
        $dataClass = $arguments[0] ?? null;

        return OptionCast::clearable(Option::fromValue($dataClass));
    }

    /**
     * Empties the model column the Option was read from.
     */
    public function clear(): void
    {
        $this->model->setAttribute($this->column, new None());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get()
    {
        return $this->option->get();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrElse($default)
    {
        return $this->option->getOrElse($default);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrCall($callable)
    {
        return $this->option->getOrCall($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getOrThrow(Exception $ex)
    {
        return $this->option->getOrThrow($ex);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isEmpty(): bool
    {
        return $this->option->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isDefined(): bool
    {
        return $this->option->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function orElse(PhpOption\Option $else)
    {
        return $this->option->orElse($else);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forAll($callable)
    {
        return $this->option->forAll($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function map($callable)
    {
        return $this->option->map($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function flatMap($callable)
    {
        return $this->option->flatMap($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filter($callable)
    {
        return $this->option->filter($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filterNot($callable)
    {
        return $this->option->filterNot($callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function select($value)
    {
        return $this->option->select($value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reject($value)
    {
        return $this->option->reject($value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldLeft($initialValue, $callable)
    {
        return $this->option->foldLeft($initialValue, $callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function foldRight($initialValue, $callable)
    {
        return $this->option->foldRight($initialValue, $callable);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ifDefined($callable): void
    {
        $this->option->ifDefined($callable);
    }

    /**
     * {@inheritDoc}
     *
     * @return Traversable<int, T>
     */
    #[Override]
    public function getIterator(): Traversable
    {
        return $this->option->getIterator();
    }
}
