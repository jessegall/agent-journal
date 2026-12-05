<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Data\Attributes\Rules\ExternalId;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;

/**
 * Every id a Data, Dto or Resource holds as text carries the rule of what it holds: #[Ulid] for a ULID, #[Uuid] for a
 * UUID, #[ExternalId] for an id another program makes. A value a command carries is left out: the bus never reads its
 * rules and refuses them, unless the value is marked ValidationOnRead.
 */
final class IdPropertyRules
{
    private const string ID_NAME = '/(^id$|Id$)/';

    /**
     * Each id property under these folders without its rule, as Class::property.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function missingIn(array $folders): array
    {
        $classes = ScanCache::findings(new ClassesDeclared(), DomainFiles::in($folders));
        $carried = CommandCarriedValues::of($classes);
        $ruled = array_values(array_diff($classes, $carried));
        $missing = array_merge(...array_map(self::missingOf(...), $ruled));
        sort($missing);

        return $missing;
    }

    /**
     * @return list<string>
     */
    private static function missingOf(string $class): array
    {
        if (! is_subclass_of($class, BaseData::class)) {
            return [];
        }

        $properties = new ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC);
        $declared = array_filter($properties, fn (ReflectionProperty $property) => $property->getDeclaringClass()->getName() === $class);
        $withoutRules = array_filter($declared, self::lacksItsRule(...));

        return array_values(array_map(fn (ReflectionProperty $property) => "{$class}::{$property->getName()}", $withoutRules));
    }

    private static function lacksItsRule(ReflectionProperty $property): bool
    {
        if (preg_match(self::ID_NAME, $property->getName()) !== 1 || ! self::holdsText($property)) {
            return false;
        }

        $rules = [Ulid::class, Uuid::class, ExternalId::class];

        foreach ($rules as $rule) {
            if ($property->getAttributes($rule) !== []) {
                return false;
            }
        }

        return true;
    }

    private static function holdsText(ReflectionProperty $property): bool
    {
        $type = $property->getType();
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $piece) {
            if ($piece instanceof ReflectionNamedType && $piece->getName() === 'string') {
                return true;
            }
        }

        return false;
    }
}
