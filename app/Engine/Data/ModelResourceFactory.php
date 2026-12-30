<?php

declare(strict_types=1);

namespace App\Engine\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Pipes\FillMethodValueDataPipe;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Enums\DataTypeKind;
use Spatie\LaravelData\Normalizers\Normalized\UnknownProperty;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\Creation\CreationContextFactory;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Skipped;

/**
 * Makes the resource of a model from what the model's own casts give already, without the steps that turn raw input into
 * a value class. A class or a model it does not know how to read goes through those steps after all.
 */
final class ModelResourceFactory
{
    /**
     * The kinds of values a model gives as the resource holds them.
     */
    private const array KNOWN_TYPES = [
        DataTypeKind::Default,
        DataTypeKind::Array,
        DataTypeKind::Enumerable,
        DataTypeKind::DataObject,
        DataTypeKind::DataArray,
    ];

    /**
     * The properties of each resource class that can be made this way; none for one that cannot.
     *
     * @var array<class-string<JournalResource>, Option<DataClass>>
     */
    private static array $classes = [];

    /**
     * @var array<class-string<JournalResource>, CreationContext<*>>
     */
    private static array $contexts = [];

    /**
     * The properties of a resource class that a method of a model class fills.
     *
     * @var array<string, array<string, int>>
     */
    private static array $methods = [];

    /**
     * The names of columns by the names of properties.
     *
     * @var array<string, string>
     */
    private static array $columns = [];

    /**
     * The resource of the model; none when its class has a property this factory does not know.
     *
     * @template TResource of JournalResource
     *
     * @param  class-string<TResource>  $class
     * @param  Model  $model
     * @return Option<TResource>
     */
    public static function make(string $class, Model $model): Option
    {
        $known = self::$classes[$class] ??= self::knownClassOf($class);

        if ($known->isEmpty()) {
            return new None();
        }

        $dataClass = $known->get();
        $context = self::$contexts[$class] ??= CreationContextFactory::createFromConfig($class)->get();

        $methods = self::$methods[$class.'@'.$model::class] ??= array_flip(
            FillMethodValueDataPipe::methodNames($dataClass, $model),
        );

        $values = [];

        foreach ($dataClass->properties as $name => $property) {
            $value = self::givenValueOf($property, $model, $values, $context);

            if (isset($methods[$name]) && ($value === null || $value instanceof UnknownProperty)) {
                $value = $model->{$name}();
            }

            if ($value instanceof UnknownProperty) {
                $value = self::valueOfMissing($property, $model);
            }

            if (! self::holds($property, $value)) {
                return new None();
            }

            $values[$name] = $value;
        }

        return Option::fromValue(new $class(...$values));
    }

    /**
     * Whether the property takes the value as it is.
     */
    private static function holds(DataProperty $property, mixed $value): bool
    {
        if ($value instanceof Optional) {
            return $property->type->isOptional;
        }

        if ($property->type->kind === DataTypeKind::DataArray) {
            return is_array($value) && self::areAllA($value, (string) $property->type->dataClass);
        }

        return $property->type->acceptsValue($value);
    }

    /**
     * What an attribute on the property or the model gives for it; an unknown property when that is nothing.
     *
     * @param  DataProperty  $property
     * @param  Model  $model
     * @param  array<string, mixed>  $values  those of the properties before it
     * @param  CreationContext<*>  $context
     * @return mixed
     */
    private static function givenValueOf(
        DataProperty $property,
        Model $model,
        array $values,
        CreationContext $context,
    ): mixed {
        $injected = $property->attributes->first(InjectsPropertyValue::class);

        if ($injected instanceof InjectsPropertyValue) {
            $value = $injected->resolve($property, $model, $values, $context);

            if ($value instanceof Skipped) {
                return UnknownProperty::create();
            }

            return $value;
        }

        $column = self::columnOf($property);

        if (! $model->hasAttribute($column)) {
            return UnknownProperty::create();
        }

        $value = $model->getAttribute($column);

        if ($value === null && ! $property->type->isNullable) {
            return UnknownProperty::create();
        }

        if ($value instanceof DataCollection && $property->type->kind === DataTypeKind::DataArray) {
            return $value->items();
        }

        if ($value instanceof Option || ! $property->type->acceptsType(Option::class)) {
            return $value;
        }

        return new OptionCast()->cast($property, $value, [], $context);
    }

    /**
     * What a property holds without a value: its default, nothing, or the mark of a fact that was not read.
     */
    private static function valueOfMissing(DataProperty $property, Model $model): mixed
    {
        if ($property->hasDefaultValue) {
            return $property->defaultValue;
        }

        $isRead = array_key_exists(self::columnOf($property), $model->getAttributes());

        if ($property->type->isOptional && (! $isRead || ! $property->type->acceptsType(Option::class))) {
            return Optional::create();
        }

        if ($property->type->acceptsType(Option::class)) {
            return new None();
        }

        return null;
    }

    /**
     * The column of the property, worked out once.
     */
    private static function columnOf(DataProperty $property): string
    {
        $name = $property->inputMappedName ?? $property->name;

        return self::$columns[$name] ??= Str::snake($name);
    }

    /**
     * What is known of the class when every property is one the model can fill as it is.
     *
     * @param  class-string<JournalResource>  $class
     * @return Option<DataClass>
     */
    private static function knownClassOf(string $class): Option
    {
        $dataClass = Container::getInstance()->make(DataConfig::class)->getDataClass($class);

        // A class with a from… method of its own is made by that one.
        if ($dataClass->methods->isNotEmpty() || ! $dataClass->properties->every(self::isKnown(...))) {
            return new None();
        }

        return new Some($dataClass);
    }

    /**
     * Whether the value of the property is the one of the model, or comes from an attribute on it.
     */
    private static function isKnown(DataProperty $property): bool
    {
        if (! $property->isPromoted || $property->computed) {
            return false;
        }

        $takesOption = $property->type->acceptsType(Option::class);

        // The records of a relation become resources in a later step, unless they come as an Option.
        if ($property->attributes->has(InjectsPropertyValue::class)) {
            return $takesOption || in_array($property->type->kind, self::KNOWN_TYPES, true);
        }

        return $property->cast === null && in_array($property->type->kind, self::KNOWN_TYPES, true);
    }

    /**
     * Whether each item is of the class.
     *
     * @param  array<array-key, mixed>  $items
     * @param  string  $class
     * @return bool
     */
    private static function areAllA(array $items, string $class): bool
    {
        return array_all($items, static fn (mixed $item): bool => is_a($item, $class));
    }
}
