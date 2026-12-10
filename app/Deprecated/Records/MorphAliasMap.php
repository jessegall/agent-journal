<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Support\ProjectCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Every model's morph alias, the link type a row stores when it points at another row, worked out from where the model
 * lives and never written by hand: core.<subject>.<model> for App\<Subject>\Models, and <domain>.<model> for the
 * Models folder of a domain, in kebab case.
 *
 * @deprecated
 */
final readonly class MorphAliasMap
{
    /**
     * The folders of the core models, as ProjectCode reads them.
     */
    private const array CORE_FOLDERS = [
        'app/*/Models',
    ];

    /**
     * Every core model by its alias.
     *
     * @return array<string, class-string<Model>>
     */
    public static function core(): array
    {
        $map = [];

        foreach (self::CORE_FOLDERS as $folder) {
            $path = base_path($folder);

            foreach (ProjectCode::in($path, Model::class) as $class) {
                $alias = self::aliasOf($class);

                $map[$alias] = $class;
            }
        }

        return $map;
    }

    /**
     * Every model of a domain's Models folder by its alias.
     *
     * @return array<string, class-string<Model>>
     */
    public static function ofDomain(DomainEntry $domain): array
    {
        $map = [];
        $prefix = Str::kebab($domain->name);

        foreach (ProjectCode::in("{$domain->folder}/Models", Model::class) as $class) {
            $model = self::modelName($class);
            $map["{$prefix}.{$model}"] = $class;
        }

        return $map;
    }

    /**
     * The model's own part of its alias: its class name in kebab case.
     */
    private static function modelName(string $class): string
    {
        $name = class_basename($class);

        return Str::kebab($name);
    }

    /** @param class-string<Model> $class */
    private static function aliasOf(string $class): string
    {
        $segments = explode('\\', $class);
        $namespace = array_slice($segments, 1, -1);
        $namespaceFolders = array_diff($namespace, ['Models']);
        $areas = array_map(fn (string $area) => Str::kebab($area), $namespaceFolders);

        return implode('.', ['core', ...$areas, self::modelName($class)]);
    }
}
