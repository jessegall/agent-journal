<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Http\Pages\Home\HomePage;

/**
 * Home: the overview of what needs the owner and how the week went, rendered from its page object.
 */
final readonly class HomeController
{
    public const string PAGE = HomePage::COMPONENT;

    public function __invoke(): HomePage
    {
        return HomePage::from();
    }
}
