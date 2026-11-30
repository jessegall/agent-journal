<?php

declare(strict_types=1);

namespace Tests\Unit\Web;

use App\Declarations\Page;
use App\Http\Controllers\Web\LoginController;
use App\Navigation\Enums\Icon;
use App\Support\ClientDeclarations;
use App\Support\DomainEntry;
use InvalidArgumentException;
use Tests\Fixtures\ClientDeclarations\Library\LibraryDomain;
use Tests\Fixtures\Web\FixturePageController;
use Tests\TestCase;

/**
 * Inertia's page check reads the declared components by their domain name and today's pages by their file, and
 * refuses a name it does not know.
 */
final class PageComponentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(ClientDeclarations::class, ClientDeclarations::check([
            DomainEntry::fromClass(LibraryDomain::class)->declaring(pages: [
                Page::build()
                    ->key('index')
                    ->title('Library')
                    ->icon(Icon::Docs)
                    ->controller(FixturePageController::class)
                    ->finish()->at(''),
            ]),
        ]));
    }

    public function test_a_core_page_is_found_by_its_name(): void
    {
        $finder = $this->app->make('inertia.view-finder');

        $this->assertStringEndsWith('resources/js/pages/login/Index.vue', $finder->find(LoginController::PAGE));
    }

    public function test_the_page_entry_is_the_component_file_from_the_project_root(): void
    {
        $finder = $this->app->make('inertia.view-finder');

        $this->assertSame('resources/js/pages/login/Index.vue', $finder->entry(LoginController::PAGE));
    }

    public function test_an_unknown_component_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make('inertia.view-finder')->find('nowhere/Missing');
    }
}
