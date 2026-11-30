<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeclaredPages;

use App\Declarations\Page;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Enums\Icon;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\List\ListPage;
use App\Web\Creation\SurfaceDefinition;

/**
 * Pages on a declared layout, a native part, a list page and the guest layout: none is found.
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
            LayoutNativeData::build()->component('orders/OrderForm')->props([])->finish(),
            ListPage::build(),
            new SurfaceDefinition('LoginPage', 'LoginPageBuilder', DomainClient::GUEST_LAYOUT),
        ];
    }
}
