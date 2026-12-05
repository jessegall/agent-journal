<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Bus\Support\Validation\ValidationOnRead;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;

/**
 * The value classes commands carry, directly or inside one another, that no reader validates: the bus refuses a
 * validation rule on any of them, so they carry none.
 */
final class CommandCarriedValues
{
    private const string ITEM_TYPE = '/list<([\\\\\w]+)>|array<[^,>]+,\s*([\\\\\w]+)>/';

    /**
     * @param  list<string>  $classes
     * @return list<string>
     */
    public static function of(array $classes): array
    {
        $carried = [];
        $commands = array_filter($classes, self::isCommand(...));

        foreach ($commands as $command) {
            self::collect($command, [$command], $carried);
        }

        return array_keys($carried);
    }

    private static function isCommand(string $class): bool
    {
        return class_exists($class) && is_subclass_of($class, Command::class);
    }

    /**
     * @param  list<string>  $seen
     * @param  array<string, true>  $carried
     */
    private static function collect(string $class, array $seen, array &$carried): void
    {
        if (! class_exists($class)) {
            return;
        }

        foreach (new ReflectionClass($class)->getProperties() as $property) {
            foreach (self::heldClassesOf($property) as $held) {
                if (in_array($held, $seen, true) || self::isValidatedOnRead($held)) {
                    continue;
                }

                $carried[$held] = true;
                self::collect($held, [...$seen, $held], $carried);
            }
        }
    }

    /**
     * The classes a property holds: its declared types and the item types its doc comment lists.
     *
     * @return list<string>
     */
    private static function heldClassesOf(ReflectionProperty $property): array
    {
        $type = $property->getType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $names = [];

        foreach ($types as $piece) {
            if ($piece instanceof ReflectionNamedType && ! $piece->isBuiltin()) {
                $names[] = $piece->getName();
            }
        }

        $namespace = $property->getDeclaringClass()->getNamespaceName();
        preg_match_all(self::ITEM_TYPE, (string) $property->getDocComment(), $items);
        $itemNames = array_filter([...$items[1], ...$items[2]]);

        foreach ($itemNames as $item) {
            $names[] = class_exists($item) ? $item : "{$namespace}\\{$item}";
        }

        return array_values(array_filter($names, class_exists(...)));
    }

    private static function isValidatedOnRead(string $class): bool
    {
        return class_exists($class) && new ReflectionClass($class)->getAttributes(ValidationOnRead::class) !== [];
    }
}
