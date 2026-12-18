<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Reads the findings of a scan whose findings are `class|path:line`, keeping those of value classes.
 */
final class ValueClassFindingReader
{
    /**
     * Each place under these folders the scan finds in a value class, as path:line, sorted.
     *
     * @param  class-string<CodeValidator<string>>  $scan
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function locationsIn(string $scan, array $folders): array
    {
        $findings = CodeValidatorRegistry::findings($scan, DomainFileReader::in($folders));
        $locations = array_values(array_map(self::locationOf(...), array_filter($findings, self::isValue(...))));

        sort($locations);

        return $locations;
    }

    /**
     * Whether the class a finding names is a value class.
     *
     * @param  string  $finding
     * @return bool
     */
    private static function isValue(string $finding): bool
    {
        $class = explode('|', $finding, 2)[0];

        return Reflector::isExistingClass($class) && Reflector::isStrictSubtype($class, BaseData::class);
    }

    /**
     * The path:line a finding names.
     *
     * @param  string  $finding
     * @return string
     */
    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 2)[1];
    }
}
