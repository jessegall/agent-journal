<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Bootstrap;

use App\Deprecated\Support\Bootstrap\Exceptions\FileOutsideAutoload;
use App\Engine\Reflection\Reflector;
use Composer\Autoload\ClassLoader;

/**
 * The class a PHP file declares, read from Composer's PSR-4 roots: each domain's src folder maps to its own
 * namespace, which Laravel's guess from the base path cannot know. Each instance holds a snapshot of the roots.
 *
 * @deprecated
 */
final class Psr4ClassNameReader
{
    /**
     * @param  array<string, string>  $roots  each real folder and the namespace it holds, the deepest folder first
     */
    private function __construct(private readonly array $roots) {}

    /**
     * The roots as Composer has registered them now.
     */
    public static function fromComposer(): self
    {
        $roots = [];

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $namespace => $folders) {
                foreach ($folders as $folder) {
                    $roots[self::withoutSteps($folder)] = $namespace;
                }
            }
        }

        uksort($roots, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return new self($roots);
    }

    /**
     * A folder as Composer names it, such as /app/vendor/composer/../../app, with its '.' and '..' steps taken: the
     * paths Composer builds from its own real folder, so no disk is read to resolve them.
     */
    private static function withoutSteps(string $folder): string
    {
        $names = [];

        foreach (explode('/', $folder) as $name) {
            if (self::isParentSegment($name)) {
                array_pop($names);

                continue;
            }

            if (self::isFolderName($name)) {
                $names[] = $name;
            }
        }

        return '/'.implode('/', $names);
    }

    /**
     * The class name of a file under one of the roots, such as Domain\Library\Listeners\ShelveBook for
     * domain/Library/src/Listeners/ShelveBook.php.
     *
     * @return class-string
     */
    public function classOf(string $path): string
    {
        foreach ($this->roots as $folder => $namespace) {
            if (! $this->isWithinFolder($path, $folder)) {
                continue;
            }

            return $this->classUnderRoot($path, $folder, $namespace);
        }

        throw FileOutsideAutoload::for($path);
    }

    /** @return class-string */
    private function classUnderRoot(string $path, string $folder, string $namespace): string
    {
        $relativeStart = strlen($folder) + 1;
        $relativeClass = substr($path, $relativeStart, -4);
        $class = $namespace.str_replace(DIRECTORY_SEPARATOR, '\\', $relativeClass);

        if (Reflector::exists($class)) {
            return $class;
        }

        throw FileOutsideAutoload::missingClass($path, $class);
    }

    private static function isParentSegment(string $name): bool
    {
        return $name === '..';
    }

    /** @phpstan-assert-if-true !='' $name */
    private static function isFolderName(string $name): bool
    {
        return $name !== '' && $name !== '.';
    }

    private function isWithinFolder(string $path, string $folder): bool
    {
        return str_starts_with($path, $folder.DIRECTORY_SEPARATOR);
    }
}
