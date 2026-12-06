<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The classes and enums PHP files declare, read from their namespace and declaration lines.
 */
final class DeclaredClassScan
{
    /**
     * Each folder's classes once read, so a test that asks again in the same process reads no file twice.
     *
     * @var array<string, array<class-string, string>>
     */
    private static array $folders = [];

    /**
     * Every class the folders' PHP files declare, by its full name, with the source it is declared in.
     *
     * @param  list<string>  $folders
     * @return array<class-string, string>
     */
    public static function in(array $folders): array
    {
        $classes = [];

        foreach ($folders as $folder) {
            self::$folders[$folder] ??= self::declaredIn($folder);
            $classes = [...$classes, ...self::$folders[$folder]];
        }

        return $classes;
    }

    /**
     * @return array<class-string, string>
     */
    private static function declaredIn(string $folder): array
    {
        $classes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $isPhp = $file instanceof SplFileInfo && $file->getExtension() === 'php';
            $source = $isPhp ? (string) file_get_contents($file->getPathname()) : '';
            $class = self::of($source);

            if ($class !== null) {
                $classes[$class] = $source;
            }
        }

        return $classes;
    }

    /**
     * The class a PHP source declares, none for a source without a namespace or a class.
     *
     * @return class-string|null
     */
    public static function of(string $source): string|null
    {
        $hasNamespace = preg_match('~^namespace ([\w\\\\]+);~m', $source, $namespace) === 1;
        $hasClass = preg_match('~^(?:final |abstract |readonly )*(?:class|enum) (\w+)~m', $source, $class) === 1;

        if (! $hasNamespace || ! $hasClass) {
            return null;
        }

        /** @var class-string $name */
        $name = $namespace[1].'\\'.$class[1];

        return $name;
    }
}
