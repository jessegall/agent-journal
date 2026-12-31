<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReservedPageProps\app\Http;

use App\Http\Pages\PageObject;

class ShelfPage extends PageObject
{
    public string $example;

    public string $books;

    private string $viewer;
}
