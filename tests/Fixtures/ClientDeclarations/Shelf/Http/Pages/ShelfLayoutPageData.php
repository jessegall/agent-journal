<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class ShelfLayoutPageData extends LayoutPageData
{
    /** @use Buildable<ShelfLayoutPageDataFields> */
    use Buildable;

    protected const string FIELDS = ShelfLayoutPageDataFields::class;
}
