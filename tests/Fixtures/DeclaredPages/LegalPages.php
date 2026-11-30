<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeclaredPages;

use App\Declarations\Page;
use App\Http\Components\List\ListPage;
use App\Navigation\Enums\Icon;

/**
 * Pages on a declared layout and a list page: none is found.
 */
final class LegalPages
{
    public function pages(): array
    {
        return [
            Page::build()
                ->key('orders')
                ->title('Orders')
                ->icon(Icon::Accounts)
                ->declaredLayout()
                ->withWindow('OrdersPaneData', 'OrdersPaneBuilder', 'OrdersPane.vue')
                ->finish(),
            ListPage::build(),
        ];
    }
}
