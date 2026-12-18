<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Contracts;

use App\Engine\Options\Option;
use App\Engine\Reflection\Exceptions\ClassMissing;
use App\Engine\Reflection\ReflectedClosure;
use App\Engine\Reflection\Reflector;
use Closure;

/**
 * Gives a class the process's one Reflector of a type, so it takes the factory in its constructor instead of calling
 * Reflector::of itself.
 */
interface ReflectorFactory
{
    /**
     * The Reflector of a class named, or of an object's own class; an object given is not kept.
     *
     * @template T of object
     *
     * @param  class-string<T>|T  $type
     * @return Reflector<T>
     *
     * @throws ClassMissing
     */
    public function make(string|object $type): Reflector;

    /**
     * The closure's parameters and return type.
     */
    public function closureSignature(Closure $closure): ReflectedClosure;

    /**
     * The reflection of a named type if its autoloader can load it.
     *
     * @param  string  $name
     * @return Option<Reflector<object>>
     */
    public function find(string $name): Option;

    /**
     * Whether the subject, a class name or an object, extends or implements this type as a strict subtype; false for
     * a name no autoloader can load.
     *
     * @template S of object
     *
     * @param  string|object  $subject
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true class-string<S>|S $subject
     */
    public function isSubclassOf(string|object $subject, string $type): bool;

    /**
     * Whether the subject, a class name or an object, is this type or a subtype of it; false for a name no autoloader
     * can load.
     *
     * @template S of object
     *
     * @param  string|object  $subject
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true class-string<S>|S $subject
     */
    public function is(string|object $subject, string $type): bool;
}
