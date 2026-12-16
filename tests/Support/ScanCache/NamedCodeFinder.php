<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * Finds the files of the scan and support classes a scan names in its code, and those they name in turn, so the version of
 * a scan's facts changes with every class that works them out.
 */
final class NamedCodeFinder
{
    /**
     * The import.
     */
    private const string IMPORT = '/^use (Tests\\\\Architecture\\\\(?:Support|Validators)\\\\[\w\\\\]+)/m';

    /**
     * The class name.
     */
    private const string CLASS_NAME = '/\b[A-Z]\w+/';

    /**
     * The files the classes of a file name, by the file.
     *
     * @var array<string, list<string>>
     */
    private static array $named = [];

    /**
     * Every file the scan's file leads to, itself left out, in a steady order.
     *
     * @param  string  $file
     * @return list<string>
     */
    public static function filesFrom(string $file): array
    {
        $found = [$file => true];
        $pending = [$file];

        while ($pending !== []) {
            foreach (self::filesNamedIn(array_pop($pending)) as $named) {
                if (! isset($found[$named])) {
                    $found[$named] = true;

                    $pending[] = $named;
                }
            }
        }

        unset($found[$file]);

        $files = array_keys($found);

        sort($files);

        return $files;
    }

    /**
     * The files of the classes the file imports from the rules and their support, and of those beside it that it names.
     *
     * @param  string  $file
     * @return list<string>
     */
    private static function filesNamedIn(string $file): array
    {
        return self::$named[$file] ??= self::readNamesOf($file);
    }

    /**
     * @param  string  $file
     * @return list<string>
     */
    private static function readNamesOf(string $file): array
    {
        $code = (string) file_get_contents($file);
        $root = dirname(__DIR__, 3);

        preg_match_all(self::IMPORT, $code, $imports);
        preg_match_all(self::CLASS_NAME, $code, $names);

        $imported = array_map(static fn (string $class): string => self::pathOf($root, $class), $imports[1]);
        $beside = array_map(static fn (string $name): string => dirname($file)."/{$name}.php", array_unique($names[0]));

        return array_values(array_filter([...$imported, ...$beside], is_file(...)));
    }

    /**
     * Where the class of the tests lies.
     */
    private static function pathOf(string $root, string $class): string
    {
        $relative = str_replace(['Tests\\', '\\'], ['tests/', '/'], $class);

        return "{$root}/{$relative}.php";
    }
}
