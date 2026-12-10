<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;

/**
 * A value class renames its output with #[MapOutputName] and lets Spatie unwrap its enums; a toArray() written only to
 * rename or unwrap is listed.
 */
final class RenamingToArrayRule
{
    /**
     * Each value class under these folders with such a toArray(), as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = ArchitectureTester::findings(RenamingToArrayScan::class, DomainFileReader::in($folders));
        $locations = array_values(array_map(self::locationOf(...), array_filter($findings, self::isValue(...))));
        sort($locations);

        return $locations;
    }

    private static function isValue(string $finding): bool
    {
        $class = explode('|', $finding, 2)[0];

        return Reflector::isExistingClass($class) && Reflector::extendsType($class, BaseData::class);
    }

    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 2)[1];
    }
}
