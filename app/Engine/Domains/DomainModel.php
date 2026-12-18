<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\EventRaiser;
use App\Engine\Domains\Concerns\AssignsSequenceNumbers;
use App\Engine\Domains\Concerns\ClearsOptions;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;

/**
 * The base of every model of a domain on the engine: keyed by a ULID, writing only its own rows, raising its own events
 * and numbering the columns it marks with #[SequenceNumber].
 */
abstract class DomainModel extends Model implements EventRaiser
{
    use AssignsSequenceNumbers;
    use ClearsOptions;
    use HasUlids;
    use RaisesEvents;

    /**
     * Every column is written by the model's own methods, so none is open to mass assignment.
     *
     * @var list<string>
     */
    protected $guarded = ['*'];

    // ----------[ Getters ]----------

    /**
     * The model as the one value it is sent out as.
     */
    abstract public function asResource(): Resource;

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public function newEloquentBuilder($query): ModelQuery
    {
        /**
         * @var ModelQuery<static> $builder
         */
        $builder = new ModelQuery($query);

        return $builder;
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function newBelongsTo(Builder $query, Model $child, $foreignKey, $ownerKey, $relation)
    {
        return new OptionBelongsTo($query, $child, $foreignKey, $ownerKey, $relation);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function newHasOne(Builder $query, Model $parent, $foreignKey, $localKey)
    {
        return new OptionHasOne($query, $parent, $foreignKey, $localKey);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function newHasMany(Builder $query, Model $parent, $foreignKey, $localKey)
    {
        return new OptionHasMany($query, $parent, $foreignKey, $localKey);
    }

    /**
     * Sets each value the Data was given on the column of its name. The closure gets every given value with the name of its
     * property; what it returns is set in the value's place, and nothing returned keeps the value.
     *
     * @param  Data|Dto  $data
     * @param  Closure(mixed, string): mixed  $change
     */
    protected function fillFromData(Data|Dto $data, Closure $change = self::asGiven(...)): void
    {
        $given = Container::getInstance()->make(GivenValueReader::class)->valuesOf($data);

        foreach ($given as $property => $value) {
            $this->setAttribute(Str::snake($property), $change($value, $property) ?? $value);
        }
    }

    /**
     * Sets the named values of the Data or Resource on the columns of their names, as they are, for a method that takes
     * only some of its values.
     *
     * @param  Data|Dto|resource  $data
     * @param  string  ...$properties
     */
    protected function fillColumnsFrom(Data|Dto|Resource $data, string ...$properties): void
    {
        foreach ($properties as $property) {
            $this->setAttribute(Str::snake($property), $data->{$property});
        }
    }

    /**
     * The value itself, for a model that takes every value as it was given.
     */
    protected static function asGiven(mixed $value): mixed
    {
        return $value;
    }
}
