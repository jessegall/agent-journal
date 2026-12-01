<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeclaredPages;

use Inertia\Inertia;

/**
 * A page rendered outside a page route's controller: the render is found.
 */
final class FoundPages
{
    public function orders(): mixed
    {
        return Inertia::render('Orders');
    }
}
