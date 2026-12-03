<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Navigation\Contracts\NavigationChildren;
use App\Http\Navigation\Declarations\NavigationItem;

final class ShelfItems implements NavigationChildren
{
    public function children(): array
    {
        return [NavigationItem::link('shelf-1', 'Top shelf', 'library.book', values: ['book' => '7'])];
    }
}
