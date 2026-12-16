<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Contracts;

use App\Engine\Reflection\Exceptions\ClassMissing;

/**
 * Gives a domain what it may read of a class, read once for the process; the engine's own code takes the full
 * ReflectorFactory instead.
 */
interface TypeReflector
{
    /**
     * What the class named, or an object's own class, declares.
     *
     * @template T of object
     *
     * @param  class-string<T>|T  $type
     * @return Reflector<T>
     *
     * @throws ClassMissing
     */
    public function of(string|object $type): Reflector;
}
