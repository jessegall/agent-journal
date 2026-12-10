<?php

declare(strict_types=1);

namespace App\Support\Reflection\Contracts;

use App\Support\Reflection\Exceptions\ClassMissing;

/**
 * Hands a domain what it may ask of a class, read once for the process; Core's own code takes the full
 * ReflectorFactory instead.
 *
 * @deprecated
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
