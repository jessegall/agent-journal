<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Exceptions\ClassMissing;
use Closure;
use ReflectionClass;

/**
 * The Reflector per loaded type in this catalogue, found by any spelling PHP accepts for that type: its name, an alias,
 * a leading backslash or other letter case. It stores no object it was given and no missing name.
 */
final class ReflectorCache
{
    /**
     * Each Reflector by its type's canonical name.
     *
     * @var array<class-string, Reflector<object>>
     */
    private array $reflectors = [];

    /**
     * The canonical name of each loaded type by a lowercase spelling it was looked up by: its own name or an alias.
     *
     * @var array<string, class-string>
     */
    private array $canonicalNames = [];

    /**
     * The one Reflector of the type a spelling names, built by $build the first time the type is requested.
     *
     * @param  string  $name  any spelling PHP accepts for the type
     * @param  Closure(class-string): Reflector<object>  $build
     * @return Reflector<object> the Reflector of exactly the type $name names
     *
     * @throws ClassMissing
     */
    public function reflector(string $name, Closure $build): Reflector
    {
        $canonical = $this->canonicalNameOf($name);

        return $this->reflectors[$canonical] ??= $build($canonical);
    }

    /**
     * The name PHP itself uses for the class, however it was spelled.
     *
     * @param  string  $name
     * @return class-string
     *
     * @throws ClassMissing
     */
    private function canonicalNameOf(string $name): string
    {
        $spelling = strtolower(ltrim($name, '\\'));

        $known = $this->canonicalNames[$spelling] ?? null;

        if ($known !== null) {
            return $known;
        }

        if (! self::loads($name)) {
            throw ClassMissing::for($name);
        }

        return $this->canonicalNames[$spelling] = new ReflectionClass($name)->getName();
    }

    /**
     * Whether a class, interface, trait or enum of this name can be loaded.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    private static function loads(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name) || enum_exists($name);
    }
}
