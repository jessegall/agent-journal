<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeclaredPages;

use App\Declarations\Page;
use App\Declarations\Page as Screen;
use App\Navigation\Enums\Icon;
use App\Web\Creation\SurfaceDefinition;
use Inertia\Inertia;

/**
 * Pages registered past the declared layouts: each is found.
 */
final class FoundPages
{
    public function pages(): array
    {
        $split = Page::build()->key('split')->title('Split');

        return [
            Page::build()->key('orders')->title('Orders')->icon(Icon::Accounts)->component('Orders.vue')->finish(),
            Page::build()->key('undeclared')->title('Undeclared')->icon(Icon::Accounts)->finish(),
            $split->declaredLayout()->finish(),
            Screen::build()->key('aliased')->title('Aliased')->component('Aliased.vue')->finish(),
            new Page(key: 'built'),
            new SurfaceDefinition('LoginPage', 'LoginPageBuilder', 'Login.vue'),
            Inertia::render('Orders'),
        ];
    }
}
