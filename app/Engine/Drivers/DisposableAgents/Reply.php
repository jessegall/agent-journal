<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Exceptions\ReplyPropertyUnsupported;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The shape of a disposable agent's reply: its public properties, with their validation, are what the agent must give.
 */
abstract class Reply extends JournalDto
{
    /**
     * The JSON schema of the properties.
     *
     * @return array<string, mixed>
     */
    final public static function schema(): array
    {
        $types = [];

        foreach (Reflector::of(static::class)->declaredProperties() as $property) {
            $types[$property->name()] = self::typeOf($property);
        }

        return JsonSchema::object($types)->withoutAdditionalProperties()->toArray();
    }

    /**
     * The reply with the values; none when they break its validation, or are not exactly its properties, each of its
     * own type: nothing is made of a value that is almost right.
     *
     * @param  array<array-key, mixed>  $values
     * @return Option<static>
     */
    final public static function ofValues(array $values): Option
    {
        if (! self::isOfSchema($values)) {
            return new None();
        }

        $validator = Container::getInstance()->make(Factory::class)->make($values, static::getValidationRules($values));

        return Option::when($validator->passes(), static fn (): static => static::from($values));
    }

    /**
     * Whether the values are exactly the properties, each of its own type and no text without words.
     *
     * @param  array<array-key, mixed>  $values
     * @return bool
     */
    private static function isOfSchema(array $values): bool
    {
        $types = [];

        foreach (Reflector::of(static::class)->declaredProperties() as $property) {
            $types[$property->name()] = $property->namedType()->getOrElse('mixed');
        }

        $isEachOfItsType = array_all(
            $values,
            static fn (mixed $value, int|string $name): bool => get_debug_type($value) === ($types[$name] ?? null)
                && (! is_string($value) || trim($value) !== ''),
        );

        return $isEachOfItsType && count($values) === count($types);
    }

    /**
     * The schema of one property.
     */
    private static function typeOf(ReflectedProperty $property): Type
    {
        $type = match ($property->namedType()->getOrElse('mixed')) {
            'string' => self::textOf($property),
            'int' => JsonSchema::integer(),
            'bool' => JsonSchema::boolean(),
            default => throw ReplyPropertyUnsupported::of($property),
        };

        return $type->required();
    }

    /**
     * The schema of a text, with the length its property allows.
     */
    private static function textOf(ReflectedProperty $property): Type
    {
        $text = JsonSchema::string()->min(1);

        foreach ($property->findAttribute(Max::class) as $limit) {
            $text->max((int) $limit->parameters()[0]);
        }

        return $text;
    }
}
