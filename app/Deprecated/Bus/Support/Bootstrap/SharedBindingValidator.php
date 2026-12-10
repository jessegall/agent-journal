<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Support\Bootstrap;

use App\Engine\Reflection\Reflector;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use RuntimeException;

/**
 * Refuses a handler or middleware class the container shares: each command builds its own, so none is kept.
 *
 * @deprecated
 */
final readonly class SharedBindingValidator
{
    /**
     * @param  class-string  $class
     * @param  callable(string): RuntimeException  $refusal
     */
    public static function validate(string $class, callable $refusal): void
    {
        $declaration = Reflector::of($class);

        if (self::hasSharedBinding($declaration, $class)) {
            throw $refusal('it is kept between commands (Singleton, Scoped or shared); it is built fresh for each one');
        }
    }

    /**
     * @param  \App\Support\Reflection\Reflector<*>  $declaration
     */
    private static function hasSharedBinding(Reflector $declaration, string $class): bool
    {
        return $declaration->hasAttribute(Singleton::class)
            || $declaration->hasAttribute(Scoped::class)
            || Container::getInstance()->isShared($class);
    }
}
