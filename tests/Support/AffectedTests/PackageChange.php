<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The packages whose locked version or required constraint differs between two versions of composer.lock or
 * composer.json: added, changed and removed alike.
 */
final readonly class PackageChange
{
    /**
     * The names of the packages that differ.
     *
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @return list<string>
     */
    public static function namesBetween(array $before, array $after): array
    {
        $names = array_unique([
            ...array_keys($before),
            ...array_keys($after),
        ]);

        return array_values(array_filter($names, fn (string $name): bool => ($before[$name] ?? null) !== ($after[$name] ?? null)));
    }
}
