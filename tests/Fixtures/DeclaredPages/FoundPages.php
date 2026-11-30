<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeclaredPages;

use App\Declarations\Page;
use App\Declarations\Page as Screen;
use App\Navigation\Enums\Icon;
use Inertia\Inertia;

/**
 * Pages registered past the declarations: each is found.
 */
final class FoundPages
{
    public function pages(): array
    {
        $split = Page::build()->key('split')->title('Split');

        return [
            Page::build()->key('orders')->title('Orders')->icon(Icon::Accounts)->finish(),
            $split->controller('OrdersController')->finish(),
            Screen::build()->key('aliased')->title('Aliased')->finish(),
            new Page(key: 'built'),
            Inertia::render('Orders'),
        ];
    }
}
