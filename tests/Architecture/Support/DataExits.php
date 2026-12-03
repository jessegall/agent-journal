<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\ScanCache;

/**
 * Which base each Spatie value class needs by where its values go: a Resource stands for a model and crosses the
 * process edge, a Data crosses it otherwise (out to the frontend, a client, storage, a queue or JSON, or in from one),
 * and a Dto never crosses it. Following what crossing values hold, a value inside one crosses with it.
 */
final readonly class DataExits
{
    /**
     * Each value class whose base is not the one it needs, as "class: base -> needed", sorted by class.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function misbasedIn(array $folders): array
    {
        $holds = [];
        $crossing = [];
        $values = [];

        foreach (ScanCache::findingsInFolders(new DataExitScan(), $folders) as $shapes) {
            foreach ($shapes as $shape) {
                array_push($crossing, ...$shape['sends']);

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

        $reached = self::reachedFrom($crossing, $holds);
        $faults = [];

        foreach ($values as $type => $shape) {
            $needed = match (true) {
                ! isset($reached[$type]) => 'Dto',
                $shape['isModelView'] => 'Resource',
                default => 'Data',
            };

            if ($needed !== $shape['base']) {
                $faults[] = "{$type}: {$shape['base']} -> {$needed}";
            }
        }

        sort($faults);

        return $faults;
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
