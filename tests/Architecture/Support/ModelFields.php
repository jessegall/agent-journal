<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Eloquent\JournalModel;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Spatie\LaravelData\Contracts\BaseData;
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
        $places = array_map(self::placeOf(...), array_filter($findings, self::bypassesResource(...)));
        $places = array_values(array_unique($places));
        sort($places);

        return $places;
    }

    private static function bypassesResource(string $finding): bool
    {
        [$value, $model, $field] = explode('|', $finding, 4);

        if ($field === self::KEY) {
            return false;
        }

        $isValue = class_exists($value) && is_subclass_of($value, BaseData::class);

        if (! $isValue || ! is_subclass_of($model, JournalModel::class)) {
            return false;
        }

        $resource = self::resourceOf($model);

        if ($resource === null || $resource === $value) {
            return false;
        }

        return $field === '*' || new ReflectionClass($resource)->hasProperty(Str::camel($field));
    }

    /**
     * The Resource the model's asResource() gives.
     *
     * @param  class-string  $model
     */
    private static function resourceOf(string $model): ?string
    {
        $type = new ReflectionMethod($model, 'asResource')->getReturnType();

        return $type instanceof ReflectionNamedType ? $type->getName() : null;
    }

    private static function placeOf(string $finding): string
    {
        return explode('|', $finding, 4)[3];
    }
}
