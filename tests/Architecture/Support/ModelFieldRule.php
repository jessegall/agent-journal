<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\DomainModel;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\Reflector;
use Illuminate\Support\Str;
use Spatie\LaravelData\Contracts\BaseData;
use Symfony\Component\HttpFoundation\JsonResponse;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Models\ModelFieldScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A model's fields go out only through its one Resource: a value that is no Resource of the model, built from the
 * model whole or from a field its Resource holds, is listed. The model's id only names the record, so it may be read.
 */
final class ModelFieldRule
{
    private const string KEY = 'id';

    /**
     * Each place under these folders such a value is built, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function bypassingIn(array $folders): array
    {
        $findings = CodeValidatorRegistry::findings(ModelFieldScan::class, DomainFileReader::in($folders));
        $bases = DataExitRule::basesIn($folders);
        $bypasses = array_filter($findings, fn (string $finding) => self::bypassesResource($finding, $bases));
        $locations = array_map(self::locationOf(...), $bypasses);
        $locations = array_values(array_unique($locations));

        sort($locations);

        return $locations;
    }

    /** @param array<string, array{base: string, needed: string}> $bases */
    private static function bypassesResource(string $finding, array $bases): bool
    {
        [$value, $model, $field] = explode('|', $finding, 4);

        $rawJson = Reflector::matchesType($value, JsonResponse::class);

        if ($field === self::KEY || (! $rawJson && ($bases[$value]['needed'] ?? 'Dto') === 'Dto')) {
            return false;
        }

        $isValue = $rawJson || Reflector::isStrictSubtype($value, BaseData::class);

        if (! $isValue || ! Reflector::isStrictSubtype($model, DomainModel::class)) {
            return false;
        }

        $resource = self::resourceOf($model);

        if ($resource === null || $resource === $value) {
            return false;
        }

        if ($field === '*') {
            return true;
        }

        if (! Reflector::isExistingClass($resource)) {
            return false;
        }

        $properties = Reflector::of($resource);

        return $properties->hasProperty($field) || $properties->hasProperty(Str::camel($field));
    }

    /**
     * The Resource the model's asResource() gives.
     *
     * @param  class-string  $model
     * @return string|null
     */
    private static function resourceOf(string $model): string|null
    {
        $type = Reflector::of($model)->method('asResource')->returnType();

        return $type->filter(fn (DeclaredType $type) => $type->isNamed())->map(
            fn (DeclaredType $type) => $type->name(),
        )->getOrElse(null);
    }

    /**
     * @param  string  $finding
     * @return string
     */
    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 4)[3];
    }
}
