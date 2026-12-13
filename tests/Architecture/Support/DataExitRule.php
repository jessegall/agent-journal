<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Data\DataExitScan;

/**
 * Which base each Spatie value class needs by where its values go: a Resource is what a model's asResource() gives
 * and only goes out, a Data goes out otherwise or is stored and read back, and a Dto never leaves the server.
 * Following what crossing values hold, a value inside one crosses with it.
 */
final readonly class DataExitRule
{
    /**
     * Each value class whose base is not the one it needs, as "class: base -> needed", and each Dto named as Data, as
     * "class: named Data -> new name", sorted by class.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function wrongBaseIn(array $folders): array
    {
        $faults = [];

        foreach (self::basesIn($folders) as $type => $bases) {
            if ($bases['needed'] !== $bases['base']) {
                $faults[] = self::wrongBase($type, $bases['base'], $bases['needed']);
            }

            // A Dto is a plain value inside the code, never named as Data.
            if ($bases['needed'] === 'Dto' && str_ends_with($type, 'Data')) {
                $faults[] = self::namedData($type);
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * The fault of a value class that extends one base and needs another.
     */
    public static function wrongBase(string $type, string $base, string $needed): string
    {
        return "{$type}: {$base} -> {$needed}";
    }

    /**
     * The fault of a Dto named as Data, with the name it takes.
     */
    public static function namedData(string $type): string
    {
        $name = substr($type, 0, -4);

        return "{$type}: named Data -> {$name}";
    }

    /**
     * Each value class with the base it extends and the base its values need.
     *
     * @param  list<string>  $folders
     * @return array<string, array{base: string, needed: string}>
     */
    public static function basesIn(array $folders): array
    {
        $holds = [];
        $subclasses = [];
        $crossing = [];
        $stored = [];
        $values = [];
        $returns = [];

        foreach (CodeValidatorRegistry::findingsInFolders(DataExitScan::class, $folders) as $shapes) {
            foreach ($shapes as $shape) {
                array_push($crossing, ...$shape['sends'], ...$shape['stores']);
                array_push($stored, ...$shape['stores']);

                $returns[$shape['type']] = $shape['returns'];

                if ($shape['parent'] !== null) {
                    $subclasses[$shape['parent']][$shape['type']] = $shape['holds'];
                }

                // Only a value carries what it holds across the edge; a service's fields stay behind.
                if ($shape['base'] !== null || $shape['isTyped']) {
                    $holds[$shape['type']] = $shape['holds'];
                }

                if ($shape['isTyped']) {
                    $crossing[] = $shape['type'];
                }

                if ($shape['base'] !== null) {
                    $values[$shape['type']] = $shape;
                }
            }
        }

        $holds = self::includeSubclasses($holds, $subclasses, array_keys($values));

        $reached = self::reachedFrom(self::resolvedCalls($crossing, $returns), $holds);
        $kept = self::reachedFrom(self::resolvedCalls($stored, $returns), $holds);
        $modelResources = self::modelResourcesOf($returns);
        $bases = [];

        foreach ($values as $type => $shape) {
            $needed = match (true) {
                // A model's asResource() is the only way its fields leave, so it is a Resource, unless stored and read back.
                isset($modelResources[$type]) && ! isset($kept[$type]) => 'Resource',
                ! isset($reached[$type]) => 'Dto',
                default => 'Data',
            };

            $bases[$type] = [
                'base' => (string) $shape['base'],
                'needed' => $needed,
            ];
        }

        return $bases;
    }

    /**
     * @param  array<string, list<string>>  $holds
     * @param  array<string, array<string, list<string>>>  $subclasses
     * @param  list<string>  $parents
     * @return array<string, list<string>>
     */
    private static function includeSubclasses(array $holds, array $subclasses, array $parents): array
    {
        $pending = $parents;

        while ($pending !== []) {
            $parent = array_pop($pending);

            foreach ($subclasses[$parent] ?? [] as $type => $fields) {
                $holds[$parent][] = $type;

                $holds[$type] = [
                    ...$fields,
                    $parent,
                ];

                $pending[] = $type;
            }
        }

        return $holds;
    }

    /**
     * The classes a model's asResource() gives: each stands for its model.
     *
     * @param  array<string, array<string, list<string>>>  $returns
     * @return array<string, true>
     */
    private static function modelResourcesOf(array $returns): array
    {
        $resources = [];

        foreach ($returns as $methods) {
            foreach ($methods['asResource'] ?? [] as $resource) {
                $resources[$resource] = true;
            }
        }

        return $resources;
    }

    /**
     * The crossing classes with each call mark replaced by what that method returns.
     *
     * @param  list<string>  $crossing
     * @param  array<string, array<string, list<string>>>  $returns
     * @return list<string>
     */
    private static function resolvedCalls(array $crossing, array $returns): array
    {
        $resolved = [];

        foreach ($crossing as $type) {
            if (! str_starts_with($type, DataExitScan::CALL_MARK)) {
                $resolved[] = $type;

                continue;
            }

            [$class, $method] = explode('::', substr($type, strlen(DataExitScan::CALL_MARK)));

            array_push($resolved, ...($returns[$class][$method] ?? []));
        }

        return $resolved;
    }

    /**
     * Every class a crossing value is or holds, following what each class holds.
     *
     * @param  list<string>  $crossing
     * @param  array<string, list<string>>  $holds
     * @return array<string, true>
     */
    private static function reachedFrom(array $crossing, array $holds): array
    {
        $reached = [];
        $pending = $crossing;

        while ($pending !== []) {
            $type = array_pop($pending);

            if (isset($reached[$type])) {
                continue;
            }

            $reached[$type] = true;

            array_push($pending, ...($holds[$type] ?? []));
        }

        return $reached;
    }
}
