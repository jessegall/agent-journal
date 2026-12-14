<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\DomainModel;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Models\ModelResourceScan;
use Tests\Architecture\Validators\Models\ResourceBuildScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every model of the journal gives its own one Resource through asResource(): a model without the method, two models
 * giving the same Resource, or a Resource built anywhere else, is listed.
 */
final class ModelResourceRule
{
    /**
     * Each model under these folders that declares no asResource(), as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function withoutResourceIn(array $folders): array
    {
        $models = array_filter(self::modelsIn($folders), fn (array $model) => $model['resource'] === null);

        return self::locationsOf($models);
    }

    /**
     * Each model under these folders whose asResource() gives a Resource another model gives too, as path:line.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function sharingResourceIn(array $folders): array
    {
        $models = array_filter(self::modelsIn($folders), fn (array $model) => $model['resource'] !== null);
        $givers = array_count_values(array_column($models, 'resource'));

        return self::locationsOf(array_filter($models, fn (array $model) => $givers[$model['resource']] > 1));
    }

    /**
     * Each place under these folders that builds a model's Resource outside a model's asResource(), as path:line: only
     * the model makes its resource.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function builtOutsideModelIn(array $folders): array
    {
        $resources = array_filter(array_column(self::modelsIn($folders), 'resource'));
        $builds = CodeValidatorRegistry::findings(ResourceBuildScan::class, DomainFileReader::in($folders));

        $outside = array_filter(
            $builds,
            fn (array $build) => ! $build['inAsResource'] && in_array($build['class'], $resources, true),
        );

        return self::locationsOf($outside);
    }

    /**
     * @param  list<string>  $folders
     * @return list<array{class: string, parent: string, isAbstract: bool, resource: string|null, place: string}>
     */
    private static function modelsIn(array $folders): array
    {
        $classes = CodeValidatorRegistry::findings(ModelResourceScan::class, DomainFileReader::in($folders));
        $parents = array_column($classes, 'parent', 'class');

        return array_values(array_filter(
            $classes,
            fn (array $class) => ! $class['isAbstract'] && self::isModel($class['class'], $parents),
        ));
    }

    /**
     * @param  array<array{place: string}>  $models
     * @return list<string>
     */
    private static function locationsOf(array $models): array
    {
        $locations = array_column($models, 'place');

        sort($locations);

        return $locations;
    }

    /**
     * Whether the class extends DomainModel, directly or through classes the scan read.
     *
     * @param  string  $class
     * @param  array<string, string>  $parents
     * @return bool
     */
    private static function isModel(string $class, array $parents): bool
    {
        $parent = $parents[$class] ?? null;

        while ($parent !== null) {
            if ($parent === DomainModel::class) {
                return true;
            }

            $parent = $parents[$parent] ?? null;
        }

        return false;
    }
}
