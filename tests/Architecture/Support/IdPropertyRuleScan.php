<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Data\Attributes\Rules\ExternalId;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every id a Data, Dto or Resource holds as text carries the rule of what it holds: #[Ulid] for a ULID, #[Uuid] for a
 * UUID, #[ExternalId] for an id another program makes. A value a command carries is left out: the bus never reads its
 * rules and refuses them, unless the value is marked ValidationOnRead.
 */
final class IdPropertyRuleScan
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
        $classes = ArchitectureTester::findings(ClassesDeclared::class, DomainFileReader::in($folders));
        $carried = CommandCarriedValueScan::of($classes);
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
        if (! Reflector::extendsType($class, BaseData::class)) {
            return [];
        }

        $properties = Reflector::of($class)->declaredProperties();
        $declared = array_filter($properties, fn (ReflectedProperty $property) => $property->isPublic());
        $withoutRules = array_filter($declared, self::lacksItsRule(...));

        return array_values(array_map(fn (ReflectedProperty $property) => "{$class}::{$property->name()}", $withoutRules));
    }

    private static function lacksItsRule(ReflectedProperty $property): bool
    {
        if (preg_match(self::ID_NAME, $property->name()) !== 1 || ! self::holdsText($property)) {
            return false;
        }

        $rules = [Ulid::class, Uuid::class, ExternalId::class];

        foreach ($rules as $rule) {
            if ($property->hasAttribute($rule)) {
                return false;
            }
        }

        return true;
    }

    private static function holdsText(ReflectedProperty $property): bool
    {
        return $property->type()->map(
            fn (DeclaredType $type) => in_array('string', $type->names(), true),
        )->getOrElse(false);
    }
}
