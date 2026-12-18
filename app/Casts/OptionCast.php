<?php

declare(strict_types=1);

namespace App\Casts;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\ColumnBinding;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\EloquentCasts\DataEloquentCast;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * A value that may not be there yet, held as an Option: None while there is nothing. On a model it reads a nullable
 * column and writes an Option or a plain value, a Data as JSON when the cast names its class; on a Data property it builds the Option and sends out its value, or null
 * for None.
 *
 * @implements CastsAttributes<Option<mixed>, Option<mixed>|mixed>
 */
final class OptionCast implements Cast, CastsAttributes, Transformer
{
    /**
     * Whether Eloquent reads the column again rather than keep the value written: a plain value is read back as its
     * Option.
     */
    public bool $withoutObjectCaching = true;

    /**
     * @param  class-string<Data>|null  $dataClass  the Data a model's JSON column holds, none for a plain value
     * @param  bool  $isClearable
     */
    public function __construct(private string|null $dataClass = null, private bool $isClearable = false) {}

    /**
     * The cast of a column whose Option a model can clear: it gives a ClearableOption bound to the column.
     *
     * @param  class-string<Data>|null  $dataClass
     * @return self
     */
    public static function clearable(string|null $dataClass = null): self
    {
        return new self($dataClass, true);
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return Option<mixed>
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): Option
    {
        $option = $this->optionOf($model, $key, $value, $attributes);

        if ($this->isClearable) {
            return new ClearableOption(new ColumnBinding($model, $key), $option);
        }

        return $option;
    }

    /**
     * The Option of the stored value: the value itself, its enum case or its Data.
     *
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return Option<mixed>
     */
    private function optionOf(Model $model, string $key, mixed $value, array $attributes): Option
    {
        $option = Option::fromValue($value);

        if ($this->dataClass === null) {
            return $option;
        }

        $isEnum = Reflector::matchesType($this->dataClass, BackedEnum::class);

        if ($isEnum) {
            return $option->map($this->dataClass::from(...));
        }

        $dataCast = new DataEloquentCast($this->dataClass);

        return $option->map(fn (string $stored): mixed => $dataCast->get($model, $key, $stored, $attributes));
    }

    /**
     * @param  Model  $model
     * @param  string  $key
     * @param  mixed  $value
     * @param  array<string, mixed>  $attributes
     * @return mixed
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        $plain = self::plainValueOf($value);

        if ($plain instanceof Data) {
            return $plain->toJson();
        }

        if ($plain instanceof BackedEnum) {
            return $plain->value;
        }

        return $plain;
    }

    /**
     * @param  DataProperty  $property
     * @param  mixed  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return Option<mixed>
     */
    #[Override]
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): Option
    {
        if ($value instanceof Option) {
            return $value->map(self::sentValueOf(...));
        }

        return Option::fromValue($value)->map(self::sentValueOf(...));
    }

    /**
     * The value a Data holds for a given one: a related record as its Resource, anything else as it is.
     */
    private static function sentValueOf(mixed $value): mixed
    {
        if ($value instanceof DomainModel) {
            return $value->asResource();
        }

        return $value;
    }

    /**
     * Gives the plain value of an Option for output.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): mixed
    {
        return self::plainValueOf($value);
    }

    /**
     * The value an Option holds, or null for None; any other value as it is.
     */
    private static function plainValueOf(mixed $value): mixed
    {
        if ($value instanceof Option) {
            return $value->getOrElse(null);
        }

        return $value;
    }
}
