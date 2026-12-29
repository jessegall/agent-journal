<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Illuminate\Support\Str;
use ReflectionClass;

/**
 * The files of the traits a class uses. PHPStan reads a trait only with a class beside it, and without the trait it calls
 * what only that one reads unused.
 */
final class TraitFiles
{
    /**
     * A trait a class uses, as Pint lays it out.
     */
    private const string TRAIT_USE = '~^    use \\\\?[A-Z]~m';

    /**
     * The traits of these files and the traits those use, without the files themselves and without what a library ships.
     *
     * @param  list<string>  $files  relative to the root
     * @param  string  $root
     * @return list<string>
     */
    public static function usedBy(array $files, string $root): array
    {
        $found = [];

        foreach (preg_grep('~\.php$~', $files) as $file) {
            $class = self::classIn($file);

            if (preg_match(self::TRAIT_USE, (string) file_get_contents("{$root}/{$file}")) !== 1) {
                continue;
            }

            if (class_exists($class) || trait_exists($class) || enum_exists($class)) {
                $found = [...$found, ...self::traitsOf(new ReflectionClass($class))];
            }
        }

        $used = array_map(static fn (string $path): string => Str::chopStart($path, "{$root}/"), array_unique($found));
        $own = preg_grep('~^(?:app|domain)/~', $used);

        return array_values(array_diff($own, $files));
    }

    /**
     * The class the place of the file stands for.
     */
    private static function classIn(string $file): string
    {
        return Str::of($file)->chopEnd('.php')->replace(['/src/', '/'], ['/', '\\'])->ucfirst()->toString();
    }

    /**
     * The files of the traits the class uses, and of those they use.
     *
     * @param  ReflectionClass<object>  $class
     * @return list<string>
     */
    private static function traitsOf(ReflectionClass $class): array
    {
        $files = [];

        foreach ($class->getTraits() as $trait) {
            $files = [...$files, (string) $trait->getFileName(), ...self::traitsOf($trait)];
        }

        return $files;
    }
}
