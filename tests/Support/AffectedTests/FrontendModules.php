<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The files of the frontend as the affected-test selection walks them: like a class, a file declares the names it can be
 * imported by, and the files that import it name one of them.
 */
final readonly class FrontendModules
{
    /**
     * The start of the name of a file of the frontend walked like a class.
     */
    public const string PREFIX = 'module:';

    /**
     * Where the aliases of the imports stand, for TypeScript and here.
     */
    private const string ALIASES = 'tsconfig.paths.json';

    /**
     * @param  array<string, string>  $folders  the folder, or the file, each alias stands for
     */
    private function __construct(private array $folders) {}

    /**
     * The frontend of the project at the root; one without a list of aliases has none.
     */
    public static function of(string $root): self
    {
        $path = "{$root}/".self::ALIASES;
        $settings = is_file($path) ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
        $folders = [];

        foreach ($settings['compilerOptions']['paths'] ?? [] as $alias => $places) {
            $folders[rtrim($alias, '*')] = substr(rtrim($places[0], '*'), strlen('./'));
        }

        uksort($folders, static fn (string $one, string $other): int => strlen($other) <=> strlen($one));

        return new self($folders);
    }

    /**
     * Whether the file is code of the frontend.
     */
    public static function isScript(string $file): bool
    {
        return str_ends_with($file, '.ts') || str_ends_with($file, '.vue');
    }

    /**
     * Whether the file holds tests of the frontend.
     */
    public static function isTest(string $file): bool
    {
        return str_ends_with($file, '.test.ts');
    }

    /**
     * The names a file can be imported by: its path, a script also without its ending, and an index by its folder.
     *
     * @param  string  $file
     * @return list<string>
     */
    public static function declaredBy(string $file): array
    {
        $names = [self::PREFIX.$file];

        if (str_ends_with($file, '.ts')) {
            $names[] = self::PREFIX.substr($file, 0, -strlen('.ts'));
        }

        if (basename($file) === 'index.ts') {
            $names[] = self::PREFIX.dirname($file);
        }

        return $names;
    }

    /**
     * The names of the project's own files among the imports of a file; a package has none.
     *
     * @param  string  $file
     * @param  list<string>  $imports
     * @return list<string>
     */
    public function namedBy(string $file, array $imports): array
    {
        $paths = array_map(fn (string $import): string => $this->pathOf($file, strtok($import, '?') ?: ''), $imports);

        return array_map(
            static fn (string $path): string => self::PREFIX.$path,
            array_values(array_unique(array_filter($paths, static fn (string $path): bool => $path !== ''))),
        );
    }

    /**
     * The path from the root that an import names, blank for a package.
     */
    private function pathOf(string $file, string $import): string
    {
        if (str_starts_with($import, '.')) {
            return self::joined(dirname($file), $import);
        }

        foreach ($this->folders as $alias => $folder) {
            $isNamed = str_ends_with($alias, '/') ? str_starts_with($import, $alias) : $import === $alias;

            if ($isNamed) {
                return $folder.substr($import, strlen($alias));
            }
        }

        return '';
    }

    /**
     * A relative path joined to a folder, with its . and .. parts worked out.
     */
    private static function joined(string $folder, string $relative): string
    {
        $parts = [];

        foreach (explode('/', "{$folder}/{$relative}") as $part) {
            match ($part) {
                '', '.' => null,
                '..' => array_pop($parts),
                default => $parts[] = $part,
            };
        }

        return implode('/', $parts);
    }
}
