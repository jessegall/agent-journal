<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageActions\Controllers;

use App\Http\Pages\Home\HomePage;
use App\Http\Pages\PageObject;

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

    /**
     * @param  class-string<PageObject>  $page
     */
    public function selected(string $page): PageObject
    {
        return $page::from();
    }
}
