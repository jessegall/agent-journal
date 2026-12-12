<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * Works out one value a page sends, made by the container with what it needs (the page's request, a domain's API).
 *
 * @template TValue
 */
interface PageResolver
{
    /**
     * The value the page sends.
     *
     * @return TValue
     */
    public function resolve(): mixed;
}
