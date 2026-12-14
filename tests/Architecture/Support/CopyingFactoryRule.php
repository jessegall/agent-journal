<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Architecture\CopyingFactoryScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A value class is hydrated from its source by Spatie, renamed with #[MapInputName]; a fromX() factory that only
 * copies the source's fields one by one is listed.
 */
final class CopyingFactoryRule
{
    /**
     * Each value class under these folders with such a factory, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = CodeValidatorRegistry::findings(CopyingFactoryScan::class, DomainFileReader::in($folders));
        $locations = array_values(array_map(self::locationOf(...), array_filter($findings, self::isValue(...))));

        sort($locations);

        return $locations;
    }

    /**
     * @param  string  $finding
     * @return bool
     */
    private static function isValue(string $finding): bool
    {
        $class = explode('|', $finding, 2)[0];

        return Reflector::isExistingClass($class) && Reflector::isStrictSubtype($class, BaseData::class);
    }

    /**
     * @param  string  $finding
     * @return string
     */
    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 2)[1];
    }
}
