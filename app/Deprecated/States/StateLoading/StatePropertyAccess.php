<?php

declare(strict_types=1);

namespace App\Deprecated\States\StateLoading;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Attributes\StoredStateName;
use App\Deprecated\States\Exceptions\StateValuesRefused;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Throwable;
use App\Deprecated\States\StateLoading\RegisteredStateType;

/**
 * A state's data: every property it declares whose type is a scalar, an array, a backed enum or a Data class. Its frame
 * saves these as JSON; every other property is a collaborator the container gives it, never saved.
 *
 * @deprecated
 */
final class StatePropertyAccess
{
    /**
     * The state's data as its frame saves it: an enum by its value, a Data class as its array.
     *
     * @return array<string, mixed>
     */
    public static function of(AgentState $state): array
    {
        $values = [];

        foreach (self::dataProperties($state::class) as $property) {
            $values[self::storedNameOf($property)] = self::saved($property->readFrom($state));
        }

        return $values;
    }

    public static function storedNameOf(ReflectedProperty $property): string
    {
        $stored = $property->attributes(StoredStateName::class)->first();

        if ($stored->isDefined()) {
            return $stored->get()->name;
        }

        return $property->name();
    }

    /**
     * The data properties of the state class, those its parents keep private too, each once by name.
     *
     * @param  class-string<AgentState>  $class
     * @return list<ReflectedProperty>
     */
    public static function dataProperties(string $class): array
    {
        $declaredProperties = self::declaredProperties($class);

        $properties = array_filter(
            $declaredProperties,
            fn (ReflectedProperty $property) => ! $property->isStatic()
                && $property->type()->map(self::isData(...))->getOrElse(false),
        );

        return array_values($properties);
    }

    /**
     * The collaborators of the state class: every property, those its parents keep private too, that names one class
     * which is no data and is never null, each given by the container and never saved.
     *
     * @param  class-string<AgentState>  $class
     * @return list<ReflectedProperty>
     */
    public static function collaboratorProperties(string $class): array
    {
        $declaredProperties = self::declaredProperties($class);

        $properties = array_filter(
            $declaredProperties,
            self::isCollaborator(...),
        );

        return array_values($properties);
    }

    /**
     * Gives a data property its empty value when it holds none yet: a Data class made from nothing. A property with a
     * default, or of any other type, is left as it is.
     */
    public static function startEmpty(AgentState $state, ReflectedProperty $property): void
    {
        if ($property->isInitializedOn($state)) {
            return;
        }

        $type = $property->type()->get();

        if (self::isDataClass($type)) {
            $property->writeTo($state, $type->name()::from([]));
        }
    }

    private static function isDataClass(DeclaredType $type): bool
    {
        return ! $type->isBuiltin() && Reflector::find($type->name())->filter(
            fn (Reflector $named) => $named->isSubclassOf(Data::class),
        )->isDefined();
    }

    /**
     * Whether a value of the type is data a frame saves: a scalar, an array, a backed enum or a Data class.
     */
    public static function isData(DeclaredType $type): bool
    {
        if (! $type->isNamed()) {
            return false;
        }

        if (self::isScalarOrArray($type)) {
            return true;
        }

        return ! $type->isBuiltin() && self::isEnumOrData($type->name());
    }

    /**
     * Every property of the state class and of the classes it extends, each once by name, the nearest first.
     *
     * @param  class-string<AgentState>  $class
     * @return list<ReflectedProperty>
     */
    private static function declaredProperties(string $class): array
    {
        $found = [];
        $type = Option::fromValue(Reflector::of($class));

        while ($type->isDefined()) {
            foreach ($type->get()->properties() as $property) {
                $found[$property->name()] ??= $property;
            }

            $type = $type->get()->parent();
        }

        return array_values($found);
    }

    /**
     * A saved value as the declared type reads it: an enum from its value, a Data class from its array.
     *
     * @throws StateValuesRefused when the value does not cast
     */
    public static function cast(RegisteredStateType $type, string $name, DeclaredType $declared, mixed $value): mixed
    {
        if (self::needsNoObjectConversion($value, $declared)) {
            return $value;
        }

        try {
            return $declared->name()::from($value);
        } catch (Throwable $reason) {
            throw StateValuesRefused::mistyped($type->key, $type->schemaVersion, $name, $reason);
        }
    }

    /**
     * Whether the named type is a backed enum or a Data class; false for a name that is no class at all.
     */
    private static function isEnumOrData(string $name): bool
    {
        return Reflector::find($name)->filter(
            fn (Reflector $type) => $type->implements(BackedEnum::class) || $type->isSubclassOf(Data::class),
        )->isDefined();
    }

    private static function saved(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof Data => $value->toArray(),
            default => $value,
        };
    }

    private static function isCollaborator(ReflectedProperty $property): bool
    {
        return ! $property->isStatic()
            && $property->type()->map(
                fn (DeclaredType $type) => $type->namesClass() && ! $type->allowsNull && ! self::isData($type),
            )->getOrElse(false);
    }

    private static function isScalarOrArray(DeclaredType $type): bool
    {
        return $type->isScalar() || $type->isNamedAs('array');
    }

    /** @phpstan-assert-if-false !=null $value */
    private static function needsNoObjectConversion(mixed $value, DeclaredType $declared): bool
    {
        return $value === null || $declared->isBuiltin() || ! self::isEnumOrData($declared->name());
    }
}
