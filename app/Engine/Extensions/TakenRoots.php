<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use Illuminate\Filesystem\Filesystem;

/**
 * The namespaces an extension of several domains may not take: those of the journal, and those that hold or stand in one
 * of a package Composer loads but the extension itself.
 */
final readonly class TakenRoots
{
    /**
     * The roots of the journal's own code.
     */
    private const array OF_THE_JOURNAL = ['App', 'Domain', 'Tests'];

    public function __construct(private Filesystem $files) {}

    /**
     * Whether someone other than the package has the root or a namespace around or in it, in any case of its letters.
     */
    public function isTaken(string $root, string $package, string $base): bool
    {
        $wanted = strtolower(trim($root, '\\').'\\');
        $first = strstr($wanted, '\\', true);

        if (array_any(self::OF_THE_JOURNAL, static fn (string $own): bool => strtolower($own) === $first)) {
            return true;
        }

        $prefixes = $this->files->getRequire("{$base}/vendor/composer/autoload_psr4.php");

        foreach ($prefixes as $prefix => $folders) {
            $held = strtolower($prefix);

            if (! str_starts_with($held, $wanted) && ! str_starts_with($wanted, $held)) {
                continue;
            }

            if (array_any($folders, fn (string $folder): bool => $this->packageOf($folder, $base) !== $package)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name of the package the folder stands in, by the nearest composer.json above it; empty without one.
     */
    private function packageOf(string $folder, string $base): string
    {
        $above = $folder;

        while (str_starts_with($above, "{$base}/")) {
            $composer = "{$above}/composer.json";

            if ($this->files->isFile($composer)) {
                return $this->files->json($composer)['name'] ?? basename($above);
            }

            $above = dirname($above);
        }

        return basename($above);
    }
}
