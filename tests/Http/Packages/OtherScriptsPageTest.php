<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Http\Controllers\RenderPageController;
use Illuminate\Routing\Router;
use Override;
use Tests\Fixtures\DisabledPages\OtherScriptsDomain;
use Tests\Fixtures\DisabledPages\OtherScriptsPage;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

/**
 * A page a package disables makes room for one of its own at the same address.
 */
#[PageTest(OtherScriptsPage::class)]
final class OtherScriptsPageTest extends EngineTestCase
{
    public function test_the_page_of_the_package_stands_at_the_address_of_the_one_it_disables(): void
    {
        $this->actor();

        $this->get('/scripts')->assertOk();

        $route = $this->app->make(Router::class)->current();

        $this->assertSame(OtherScriptsPage::class, $route?->defaults[RenderPageController::PAGE]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [OtherScriptsDomain::class];
    }
}
