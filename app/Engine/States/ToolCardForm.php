<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\Option;
use App\Engine\States\Data\ToolCardData;
use BackedEnum;
use Illuminate\Container\Container;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

/**
 * The form a tool card is written in: a card of another form can no longer be read.
 */
final class ToolCardForm
{
    /**
     * The form of each card class, worked out once for the life of the process.
     *
     * @var array<class-string<Data>, string>
     */
    private static array $forms = [];

    /**
     * A digest of the names and types of everything a card holds now.
     */
    public static function current(): string
    {
        return self::$forms[ToolCardData::class] ??= sha1(serialize(self::addClass(ToolCardData::class, [])));
    }

    /**
     * Adds what the Data or enum of the name holds, and all it leads to; any other name adds nothing.
     *
     * @param  string  $name
     * @param  array<string, array<array-key, mixed>>  $found
     * @return array<string, array<array-key, mixed>>
     */
    private static function addClass(string $name, array $found): array
    {
        if (isset($found[$name])) {
            return $found;
        }

        if (is_subclass_of($name, BackedEnum::class)) {
            return [
                ...$found,
                $name => array_column($name::cases(), 'value'),
            ];
        }

        if (! is_subclass_of($name, Data::class)) {
            return $found;
        }

        $added = [
            ...$found,
            $name => [],
        ];

        foreach (Container::getInstance()->make(DataConfig::class)->getDataClass($name)->properties as $property) {
            $types = self::typesOf($property);

            $added[$name][$property->name] = [$types, $property->type->isNullable];

            foreach ($types as $type) {
                $added = self::addClass($type, $added);
            }
        }

        return $added;
    }

    /**
     * The names of the types of the property, with those of its items and the one its cast names.
     *
     * @param  DataProperty  $property
     * @return list<string>
     */
    private static function typesOf(DataProperty $property): array
    {
        $cast = Option::fromValue($property->attributes->first(WithCast::class));

        $named = [
            ...array_keys($property->type->getAcceptedTypes()),
            $property->type->dataClass,
            $property->type->iterableItemType,
            ...$cast->map(static fn (WithCast $with): array => $with->arguments)->getOrElse([]),
        ];

        return array_values(array_filter($named, is_string(...)));
    }
}
