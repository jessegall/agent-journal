<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use JsonException;

/**
 * The model queries still started outside a resolver, by file and signature with their count: a list that only shrinks
 * as each phase of the resolver work moves its reads into resolvers, until it is empty.
 */
final class ModelQueryBaseline
{
    public const string FILE = __DIR__.'/model-query-baseline.json';

    /**
     * @return array<string, array<string, int>>
     *
     * @throws JsonException
     */
    public static function remaining(): array
    {
        return self::decoded((string) file_get_contents(self::FILE));
    }

    /**
     * @return array<string, array<string, int>>
     *
     * @throws JsonException
     */
    public static function decoded(string $json): array
    {
        /** @var array<string, array<string, int>> $baseline */
        $baseline = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        $paths = [];
        foreach ($baseline as $path => $signatures) {
            $paths[self::projectPath($path)] = $signatures;
        }
        ksort($paths);

        return $paths;
    }

    private static function projectPath(string $path): string
    {
        if (str_starts_with($path, 'app/') || str_starts_with($path, 'domain/')
            || str_starts_with($path, 'tests/') || str_starts_with($path, 'database/')) {
            return $path;
        }

        return 'app/'.$path;
    }
}
