<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Contracts;

/**
 * Something that resolves exactly one value: it takes no arguments and gets all it needs through its constructor, so
 * it can be injected anywhere and called like a function.
 *
 * @template-covariant T
 *
 * @deprecated
 */
interface Resolver
{
    /**
     * @return T
     */
    public function resolve(): mixed;

    /**
     * @return T
     */
    public function __invoke(): mixed;
}
