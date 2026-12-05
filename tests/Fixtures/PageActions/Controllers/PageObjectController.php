<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageActions\Controllers;

use App\Http\Pages\Home\HomePage;

final readonly class PageObjectController
{
    public function __invoke(): HomePage
    {
        return HomePage::from();
    }

    public function built(): mixed
    {
        return new HomePage();
    }
}
