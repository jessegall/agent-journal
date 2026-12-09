<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * A value class checks its fields only with validation attributes, run where it is read; a Data, Dto or Resource whose
 * constructor throws is listed.
 */
final class ConstructorValidationScan
{
    /**
     * Each value class under these folders whose constructor throws, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = ScanCache::findings(new ConstructorThrowScan(), DomainFileReader::in($folders));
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
