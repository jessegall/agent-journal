<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Eloquent\JournalModel;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Spatie\LaravelData\Contracts\BaseData;
use Symfony\Component\HttpFoundation\JsonResponse;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;

/**
 * A model's fields go out only through its one Resource: a value that is no Resource of the model, built from the
 * model whole or from a field its Resource holds, is listed. The model's id only names the record, so it may be read.
 */
final class ModelFields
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
        $findings = ScanCache::findings(new ModelFieldScan(), DomainFiles::in($folders));
        $bases = DataExits::basesIn($folders);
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

        $rawJson = is_a($value, JsonResponse::class, true);

        if ($field === self::KEY || (! $rawJson && ($bases[$value]['needed'] ?? 'Dto') === 'Dto')) {
            return false;
        }

        $isValue = $rawJson || is_subclass_of($value, BaseData::class);

        if (! $isValue || ! is_subclass_of($model, JournalModel::class)) {
            return false;
        }

        $resource = self::resourceOf($model);

        if ($resource === null || $resource === $value) {
            return false;
        }

        if ($field === '*') {
            return true;
        }

        if (! class_exists($resource)) {
            return false;
        }

        $properties = new ReflectionClass($resource);

        return $properties->hasProperty($field) || $properties->hasProperty(Str::camel($field));
    }

    /**
     * The Resource the model's asResource() gives.
     *
     * @param  class-string  $model
     */
    private static function resourceOf(string $model): string|null
    {
        $type = new ReflectionMethod($model, 'asResource')->getReturnType();

        return $type instanceof ReflectionNamedType ? $type->getName() : null;
    }

    private static function locationOf(string $finding): string
    {
        return explode('|', $finding, 4)[3];
    }
}
