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

        $model = Reflector::of($payload);

        foreach ($class->properties as $name => $property) {
            foreach ($this->methodFor($property, $model) as $method) {
                $properties[$name] ??= $method->invokeOn($payload);
            }
        }

        return $properties;
    }

    /**
     * The model's public method that fills the property; none when it has no such method.
     *
     * @param  DataProperty  $property
     * @param  Reflector<Model>  $model
     * @return Option<ReflectedMethod>
     */
    private function methodFor(DataProperty $property, Reflector $model): Option
    {
        if (! $model->hasPublicInstanceMethod($property->name)) {
            return new None();
        }

        return new Some($model->method($property->name))->filter($this->fillsProperty(?, $property));
    }

    /**
     * Whether the method takes no arguments and returns only what the property holds.
     */
    private function fillsProperty(ReflectedMethod $method, DataProperty $property): bool
    {
        if ($method->requiredParameterCount() > 0) {
            return false;
        }

        return $method->returnType()->filter($this->holdsEvery(?, $property))->isDefined();
    }

    /**
     * Whether the property holds every type the return type names.
     */
    private function holdsEvery(DeclaredType $type, DataProperty $property): bool
    {
        $names = $type->names();

        return $names !== [] && array_all($names, $property->type->acceptsType(...));
    }
}
