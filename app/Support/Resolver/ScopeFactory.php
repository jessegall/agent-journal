<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Container\Container;

/**
 * Makes a record scope that needs the request's services, such as who is asking: the container builds it, with the
 * inputs given by name.
 */
final class ScopeFactory
{
    /**
     * @template S of RecordScope<*>
     *
     * @param  class-string<S>  $class
     * @param  array<string, mixed>  $inputs
     * @return S
     */
    public static function make(string $class, array $inputs = []): RecordScope
    {
        return Container::getInstance()->make($class, $inputs);
    }
}
