<?php

declare(strict_types=1);

namespace App\Http\Pages;

use Spatie\LaravelData\Data;

/**
 * A page's data: every prop it sends is one of its properties, filled from the container and its resolvers, and it
 * names the Inertia component that draws it.
 */
abstract class PageObject extends Data
{
    /**
     * The Inertia component that draws the page, from its owner's pages folder.
     */
    abstract public function component(): string;
}
