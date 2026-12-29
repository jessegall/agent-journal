<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Bus\Concerns\RaisesEvents;
use App\Engine\Bus\Contracts\EventRaiser;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Domains\Concerns\AssignsSequenceNumbers;
use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Optional;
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
     * A value as it leaves its domain: a model as its resource, anything else as it is.
     */
    final public static function sentValueOf(mixed $value): mixed
    {
        if ($value instanceof self) {
            return $value->asResource();
        }

        return $value;
    }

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

    // ----------[ Asserts ]----------

    /**
     * Refuses an actor other than the one who holds the record and no user, as if the record does not exist.
     */
    protected function assertHeldBy(string $holderId, Actor $actor): void
    {
        $permissions = Container::getInstance()->make(UserPermissions::class);

        if ($actor->actorId() !== $holderId && ! $permissions->coversAll($actor)) {
            throw RecordMissing::of(static::class);
        }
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
        $given = self::givenValuesOf($data);

        foreach ($given as $property => $value) {
            $this->setAttribute(Str::snake($property), $change($value, $property) ?? $value);
        }
    }

    /**
     * The value itself, for a model that takes every value as it was given.
     */
    protected static function asGiven(mixed $value): mixed
    {
        return $value;
    }

    /**
     * The values the Data was given, by the name of their property; one that was left out or belongs to a child is not
     * among them.
     *
     * @param  Data|Dto  $data
     * @return array<string, mixed>
     */
    private static function givenValuesOf(Data|Dto $data): array
    {
        $reflector = Container::getInstance()->make(ReflectorFactory::class)->make($data);
        $values = [];

        foreach ($reflector->declaredProperties() as $property) {
            $isColumnValue = $property->isPublic() && ! $property->hasAttribute(ChildValue::class);

            if ($isColumnValue && ! $property->readFrom($data) instanceof Optional) {
                $values[$property->name()] = $property->readFrom($data);
            }
        }

        return $values;
    }
}
