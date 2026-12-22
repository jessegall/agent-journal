<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\CodeStyle\MappedCollectionScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A value class hydrates the items of a #[DataCollectionOf] property itself; a list mapped item by item into one is
 * listed.
 */
final class MappedCollectionRule
{
    /**
     * Each place under these folders a value is handed a list mapped item by item into a #[DataCollectionOf]
     * property, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $findings = CodeValidatorRegistry::findings(MappedCollectionScan::class, DomainFileReader::in($folders));
        $locations = array_values(
            array_map(self::locationOf(...), array_filter($findings, self::fillsCollection(...))),
        );
        $locations = array_values(array_unique($locations));

        sort($locations);

        return $locations;
    }

    /**
     * @param  string  $finding
     * @return bool
     */
    private static function fillsCollection(string $finding): bool
    {
        [$class, $slot] = explode('|', $finding, 3);

        if (! Reflector::isStrictSubtype($class, BaseData::class)) {
            return false;
        }

        $parameters = Reflector::of($class)->constructor()->map(
            fn (ReflectedMethod $method) => $method->parameters(),
        )->getOrElse([]);

        $parameter = self::parameterOf($parameters, $slot);

        return $parameter !== null && $parameter->hasAttribute(DataCollectionOf::class);
    }

    /**
     * The constructor parameter a slot fills: by its name, or #n for the nth.
     *
     * @param  list<ReflectedParameter>  $parameters  the class's constructor parameters
     * @param  string  $slot
     * @return ReflectedParameter|null
     */
    private static function parameterOf(array $parameters, string $slot): ReflectedParameter|null
    {
        if (str_starts_with($slot, '#')) {
            return $parameters[(int) substr($slot, 1)] ?? null;
        }

        $named = array_filter($parameters, fn (ReflectedParameter $parameter) => $parameter->name() === $slot);

        return array_values($named)[0] ?? null;
    }

    /**
     * @param  string  $finding
     * @return string
     */
    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 3)[2];
    }
}
