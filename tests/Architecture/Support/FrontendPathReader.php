<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Reads the path of a frontend file: whether the frontend rules leave it out, and where it lies in the project.
 */
final readonly class FrontendPathReader
{
    /**
     * The folder of the shell's own frontend code.
     */
    private const string SHELL = 'resources/js';

    /**
     * The folders whose files are generated or only serve tests.
     */
    private const array LEFT_OUT = [
        'generated',
        'routes',
        'actions',
        'wayfinder',
        'testing',
    ];

    /**
     * The endings of the names of files that are tests or type declarations.
     */
    private const array LEFT_OUT_NAMES = [
        '.test.ts',
        '.spec.ts',
        '.d.ts',
        'Testing.ts',
    ];

    /**
     * Whether the file is a test, a type declaration, or lies in a generated or testing folder.
     */
    public static function isLeftOut(string $path): bool
    {
        $normal = str_replace('\\', '/', $path);

        foreach (self::LEFT_OUT_NAMES as $name) {
            if (str_ends_with($normal, $name)) {
                return true;
            }
        }

        $start = strrpos($normal, self::SHELL.'/');
        $inside = $start === false ? self::relative($normal) : substr($normal, $start + strlen(self::SHELL) + 1);
        $folders = array_slice(explode('/', $inside), 0, -1);

        return array_intersect($folders, self::LEFT_OUT) !== [];
    }

    /**
     * The path from the project root; a path outside it as it is.
     */
    public static function relative(string $path): string
    {
        $prefix = base_path().'/';

        if (str_starts_with($path, $prefix)) {
            return substr($path, strlen($prefix));
        }

        return $path;
    }
}
