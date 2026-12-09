<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A value class says how its fields are checked with validation attributes on them, never with a rules() array; a
 * Data, Dto or Resource that declares rules() is listed.
 */
final class ValueRuleScan
{
    /**
     * Each value class under these folders that declares rules(), as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = ArchitectureTester::findings(RulesMethodScan::class, DomainFileReader::in($folders));
        $locations = array_values(array_map(self::locationOf(...), array_filter($findings, self::isValueClass(...))));
        sort($locations);

        return $locations;
    }

    private static function isValueClass(string $finding): bool
    {
        $class = explode('|', $finding, 2)[0];

        return Reflector::isExistingClass($class) && Reflector::extendsType($class, BaseData::class);
    }

    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 2)[1];
    }
}
