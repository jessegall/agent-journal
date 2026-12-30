<?php

declare(strict_types=1);

namespace App\Casts;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use BackedEnum;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\EloquentCasts\DataEloquentCast;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * A value that may not be there yet, held as an Option: None while there is nothing. On a model it reads a nullable
 * column and writes an Option or a plain value, a Data as JSON when the cast names its class; on a Data property it builds the Option, with the Data its class names
 * when plain values were stored, and sends out its value, or null for None.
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
     * The Data or enum of the value, none for a plain value.
     *
     * @var Option<class-string<Data>|class-string<BackedEnum>>
     */
    private readonly Option $dataClass;

    /**
     * @param  Option<class-string<Data>|class-string<BackedEnum>>|class-string<Data>|class-string<BackedEnum>  $dataClass
     * @param  bool  $isClearable
     */
    public function __construct(Option|string $dataClass = new None(), private readonly bool $isClearable = false)
    {
        $this->dataClass = Option::ensure($dataClass);
    }

    /**
     * The cast of a column whose Option a model can clear: it gives a ClearableOption bound to the column.
     *
     * @param  Option<class-string<Data>|class-string<BackedEnum>>  $dataClass
     * @return self
     */
    public static function clearable(Option $dataClass = new None()): self
    {
        return new self($dataClass, isClearable: true);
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
            return new ClearableOption($model, $key, $option);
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

        foreach ($this->enumClass() as $enum) {
            return $option->map($enum::from(...));
        }

        foreach ($this->dataClass as $class) {
            if (is_subclass_of($class, Data::class)) {
                $dataCast = new DataEloquentCast($class);

                return $option->map($dataCast->get($model, $key, ?, $attributes));
            }
        }

        return $option;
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
        $plain = Option::plainValueOf($value);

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
        return Option::ensure($value)->map($this->readValueOf(...))->map(DomainModel::sentValueOf(...));
    }

    /**
     * The value as its Data or enum case when it was stored as plain values, and anything else as it is.
     */
    private function readValueOf(mixed $value): mixed
    {
        $isStored = $this->isStorable($value);

        if (! $isStored || $this->dataClass->isEmpty()) {
            return $value;
        }

        return $this->dataClass->get()::from($value);
    }

    /**
     * Whether the value is a case of an enum.
     */
    private function holdsEnum(): bool
    {
        return $this->enumClass()->isDefined();
    }

    /**
     * The enum the value is a case of; none for a plain value or a Data.
     *
     * @return Option<class-string<BackedEnum>>
     */
    public function enumClass(): Option
    {
        foreach ($this->dataClass as $class) {
            if (is_subclass_of($class, BackedEnum::class)) {
                return new Some($class);
            }
        }

        return new None();
    }

    /**
     * Gives the value of an Option for output, as the transformer of its type writes it.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): mixed
    {
        $plain = Option::plainValueOf($value);

        $transformers = Container::getInstance()->make(DataConfig::class)->transformers;

        return Option::fromValue($transformers->findTransformerForValue($plain))
            ->map(static fn (Transformer $transformer): mixed => $transformer->transform($property, $plain, $context))
            ->getOrElse($plain);
    }

    /**
     * Whether the raw value has the shape the column stores.
     */
    private function isStorable(mixed $value): bool
    {
        if ($this->holdsEnum()) {
            return is_string($value) || is_int($value);
        }

        return is_array($value);
    }
}
