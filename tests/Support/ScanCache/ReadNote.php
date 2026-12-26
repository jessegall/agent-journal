<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use App\Engine\Reflection\Reflector;
use Composer\Autoload\ClassLoader;

/**
 * The files a scan reads beside the one it judges, noted while it collects its facts: a class counts with the files of
 * its parents, interfaces and traits. The libraries are left out, as their versions are part of every scan's version.
 */
final class ReadNote
{
    /**
     * The files read since the note began, as keys.
     *
     * @var array<string, true>
     */
    private static array $files = [];

    /**
     * The files of each class, by its name.
     *
     * @var array<string, list<string>>
     */
    private static array $filesOfClasses = [];

    /**
     * Begins an empty note.
     */
    public static function begin(): void
    {
        self::$files = [];
    }

    /**
     * The files read since the note began, without the judged file itself.
     *
     * @param  string  $judged
     * @return list<string>
     */
    public static function filesBeside(string $judged): array
    {
        return array_keys(array_diff_key(self::$files, [$judged => true]));
    }

    /**
     * Notes a file, also one that is not there.
     */
    public static function addFile(string $path): void
    {
        self::$files[$path] = true;
    }

    /**
     * Notes the files a class is made of; for a class that is not there the file that would hold it.
     */
    public static function addClass(string $name): void
    {
        self::$files += array_fill_keys(self::$filesOfClasses[$name] ??= self::filesOf($name), true);
    }

    /**
     * @param  string  $name
     * @return list<string>
     */
    private static function filesOf(string $name): array
    {
        if (! Reflector::exists($name)) {
            return self::filesNamedFor($name);
        }

        $class = Reflector::of($name);
        $traits = array_map(static fn (Reflector $trait): string => $trait->name(), $class->allTraits());
        $files = [];

        foreach ([...$class->typeNames(), ...$traits] as $type) {
            array_push($files, ...iterator_to_array(Reflector::of($type)->fileName(), false));
        }

        return array_values(array_filter($files, self::isOfProject(...)));
    }

    /**
     * The files the class loader would look for the class in.
     *
     * @param  string  $name
     * @return list<string>
     */
    private static function filesNamedFor(string $name): array
    {
        $files = [];

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $prefix => $folders) {
                if (str_starts_with($name, $prefix)) {
                    $inside = str_replace('\\', '/', substr($name, strlen($prefix))).'.php';

                    $files[] = realpath($folders[0]).'/'.$inside;
                }
            }
        }

        return array_values(array_filter($files, self::isOfProject(...)));
    }

    /**
     * Whether the file is the project's own, and of no library.
     */
    private static function isOfProject(string $file): bool
    {
        return str_starts_with($file, base_path().'/') && ! str_starts_with($file, base_path('vendor').'/');
    }
}
