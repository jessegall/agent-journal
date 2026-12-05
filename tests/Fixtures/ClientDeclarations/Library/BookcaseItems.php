<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Navigation\Contracts\NavigationChildren;
use App\Http\Navigation\Declarations\NavigationItem;

final class BookcaseItems implements NavigationChildren
{
    public function children(): array
    {
        return [NavigationItem::link('bookcase-1', 'Top bookcase', 'library.book', values: ['book' => '7'])];
    }
}
