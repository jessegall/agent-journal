<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;

/**
 * The value classes commands carry, directly or inside one another, that no reader validates: the bus refuses a
 * validation rule on any of them, so they carry none.
 */
final class CommandCarriedValueScan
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
        return Reflector::extendsType($class, Command::class);
    }

    /**
     * @param  list<string>  $seen
     * @param  array<string, true>  $carried
     */
    private static function collect(string $class, array $seen, array &$carried): void
    {
        if (! Reflector::isExistingClass($class)) {
            return;
        }

        foreach (Reflector::of($class)->properties() as $property) {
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
    private static function heldClassesOf(ReflectedProperty $property): array
    {
        $names = $property->type()->map(fn (DeclaredType $type) => $type->classNames())->getOrElse([]);
        $namespace = $property->declaringClass()->namespaceName();
        $comment = $property->documentationComment()->getOrElse('');
        preg_match_all(self::ITEM_TYPE, $comment, $items);
        $itemNames = array_filter([...$items[1], ...$items[2]]);

        foreach ($itemNames as $item) {
            $names[] = Reflector::isExistingClass($item) ? $item : "{$namespace}\\{$item}";
        }

        $classes = array_filter($names, Reflector::isExistingClass(...));

        return array_values($classes);
    }

    private static function isValidatedOnRead(string $class): bool
    {
        return Reflector::isExistingClass($class) && Reflector::of($class)->hasAttribute(ValidationOnRead::class);
    }
}
