<?php

declare(strict_types=1);

namespace App\Engine\Data\Pipes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Gives None to each Option property a value class is handed null for, and to each one that takes only an Option and
 * was not handed at all, so such a property needs no default.
 */
final class NullOptionDataPipe implements DataPipe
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
        foreach ($class->properties as $name => $property) {
            if (self::isLeftOut($property, $properties)) {
                $properties[$name] = self::unselectedValueOf($name, $payload);
            }

            if (self::isEmptyOption($property, $properties)) {
                $properties[$name] = None::create();
            }
        }

        return $properties;
    }

    /**
     * Whether the property keeps a fact that was not selected apart from one that is none, and got no value.
     *
     * @param  DataProperty  $property
     * @param  array<array-key, mixed>  $properties
     * @return bool
     */
    private static function isLeftOut(DataProperty $property, array $properties): bool
    {
        if (! $property->type->isOptional || ! $property->type->acceptsType(Option::class)) {
            return false;
        }

        return ! array_key_exists($property->name, $properties) || $properties[$property->name] instanceof Optional;
    }

    /**
     * None when the value class is made of a model that was read with the fact, else the mark of a fact left out.
     *
     * @param  string  $name
     * @param  mixed  $payload
     * @return Option<never>|Optional
     */
    private static function unselectedValueOf(string $name, mixed $payload): Option|Optional
    {
        if ($payload instanceof Model && self::isReadWith($name, $payload)) {
            return None::create();
        }

        return Optional::create();
    }

    /**
     * Whether the model was read with the fact.
     */
    private static function isReadWith(string $name, Model $model): bool
    {
        return array_key_exists(Str::snake($name), $model->getAttributes());
    }

    /**
     * Whether the property takes an Option and was handed null, or takes only an Option and was handed nothing; a
     * property that also takes a page prop is left for its resolver.
     *
     * @param  DataProperty  $property
     * @param  array<array-key, mixed>  $properties
     * @return bool
     */
    private static function isEmptyOption(DataProperty $property, array $properties): bool
    {
        $type = $property->type;
        $isGivenNull = array_key_exists($property->name, $properties) && $properties[$property->name] === null;
        $isMissing = ! array_key_exists($property->name, $properties);
        $takesOnlyOption = count($type->getAcceptedTypes()) === 1;
        $takesOption = ! $type->isNullable && $type->acceptsType(Option::class);

        return $takesOption && ($isGivenNull || ($isMissing && $takesOnlyOption));
    }
}
