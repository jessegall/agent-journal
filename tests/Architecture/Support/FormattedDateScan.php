<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A value class takes a date as a date, and its transformer writes the ISO text; a date formatted into text before it
 * is built is listed.
 */
final class FormattedDateScan
{
    /**
     * Each place under these folders a value class is built with a date formatted by hand, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = ArchitectureTester::findings(FormattedDateArgumentScan::class, DomainFileReader::in($folders));
        $locations = array_values(array_map(self::locationOf(...), array_filter($findings, self::buildsValue(...))));
        sort($locations);

        return $locations;
    }

    private static function buildsValue(string $finding): bool
    {
        $class = explode('|', $finding, 2)[0];

        return Reflector::isExistingClass($class) && Reflector::extendsType($class, BaseData::class);
    }

    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 2)[1];
    }
}
