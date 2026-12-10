<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

/**
 * The journal's pages by route name: whether a route serves a page, and the address it is served at with arguments.
 *
 * @deprecated
 */
interface DeclaredPageCatalogue
{
    /**
     * Whether the route of that name serves a page.
     */
    public function declares(string $page): bool;

    /**
     * The address the page is served at with these arguments.
     *
     * @param  array<string, string>  $arguments
     */
    public function addressOf(string $page, array $arguments): string;
}
