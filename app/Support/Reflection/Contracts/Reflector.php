<?php

declare(strict_types=1);

namespace App\Support\Reflection\Contracts;

/**
 * What a domain may ask of one reflected class: whether it declares a method, calling that method on an instance,
 * and an instance whose constructor runs only on its first use.
 *
 * @template-covariant T of object
 *
 * @deprecated
 */
interface Reflector
{
    /**
     * Whether the type declares or inherits a method of that name.
     */
    public function hasMethod(string $name): bool;

    /**
     * Whether the type has a public method of that name that is called on an instance, not statically.
     */
    public function hasPublicInstanceMethod(string $name): bool;

    /**
     * Calls the named method on the target and answers what it returns.
     */
    public function invokeMethod(string $name, object $target, mixed ...$arguments): mixed;

    /**
     * An instance whose initializer runs on its first use, so reading it builds nothing yet.
     *
     * @param  callable(T): void  $initializer
     * @return T
     */
    public function newLazyGhost(callable $initializer): object;
}
