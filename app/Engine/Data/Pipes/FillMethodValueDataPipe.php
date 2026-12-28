<?php

declare(strict_types=1);

namespace App\Engine\Data\Pipes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Fills each property a resource is given no value for from its model's public method of the same name that takes no
 * arguments and returns what the property holds, so what a model answers, such as isOnline(), reaches its resource.
 */
final class FillMethodValueDataPipe implements DataPipe
{
    /**
     * {@inheritDoc}
     *
     * @param  mixed  $payload
     * @param  DataClass  $class
     * @param  array<array-key, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return array<array-key, mixed>
     */
    #[Override]
    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        if (! $payload instanceof Model) {
            return $properties;
        }

        foreach (self::methodNames($class, $payload) as $name) {
            $properties[$name] ??= $payload->{$name}();
        }

        return $properties;
    }

    /**
     * The properties that a method of the model fills, which has the same name.
     *
     * @param  DataClass  $class
     * @param  Model  $payload
     * @return list<string>
     */
    public static function methodNames(DataClass $class, Model $payload): array
    {
        $model = Reflector::of($payload);

        return $class->properties
            ->filter(static fn (DataProperty $property): bool => self::methodFor($property, $model)->isDefined())
            ->keys()
            ->values()
            ->all();
    }

    /**
     * The model's public method that fills the property; none when it has no such method.
     *
     * @param  DataProperty  $property
     * @param  Reflector<Model>  $model
     * @return Option<ReflectedMethod>
     */
    private static function methodFor(DataProperty $property, Reflector $model): Option
    {
        if (! $model->hasPublicInstanceMethod($property->name)) {
            return new None();
        }

        return new Some($model->method($property->name))->filter(self::fillsProperty(?, $property));
    }

    /**
     * Whether the method takes no arguments and returns only what the property holds.
     */
    private static function fillsProperty(ReflectedMethod $method, DataProperty $property): bool
    {
        if ($method->requiredParameterCount() > 0) {
            return false;
        }

        return $method->returnType()->filter(self::holdsEvery(?, $property))->isDefined();
    }

    /**
     * Whether the property holds every type the return type names.
     */
    private static function holdsEvery(DeclaredType $type, DataProperty $property): bool
    {
        $names = $type->names();

        return $names !== [] && array_all($names, $property->type->acceptsType(...));
    }
}
