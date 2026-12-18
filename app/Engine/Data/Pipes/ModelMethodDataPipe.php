<?php

declare(strict_types=1);

namespace App\Engine\Data\Pipes;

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
 * arguments and returns what the property holds, so a model's question such as isOnline() reaches its resource.
 */
final class ModelMethodDataPipe implements DataPipe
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
            $isGiven = isset($properties[$name]);

            if ($isGiven || ! $model->hasPublicInstanceMethod($name)) {
                continue;
            }

            $method = $model->method($name);

            if ($this->fillsProperty($method, $property)) {
                $properties[$name] = $method->invokeOn($payload);
            }
        }

        return $properties;
    }

    /**
     * Whether the method takes no arguments and returns only what the property holds.
     */
    private function fillsProperty(ReflectedMethod $method, DataProperty $property): bool
    {
        if ($method->requiredParameterCount() > 0) {
            return false;
        }

        return $method->returnType()
            ->filter(fn (DeclaredType $type): bool => $this->holdsEvery($type, $property))
            ->isDefined();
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
