<?php

declare(strict_types=1);

namespace App\Http\Pages;

/**
 * A class that resolves exactly one value: resolve() takes no arguments and gets all it needs through the constructor,
 * so it can be injected anywhere, or named on a page object's property with the Resolver attribute.
 *
 * @template-covariant T
 */
abstract class Resolver
{
    /**
     * @return T
     */
    abstract public function resolve(): mixed;

    /**
     * @return T
     */
    public function __invoke(): mixed
    {
        return $this->resolve();
    }
}
