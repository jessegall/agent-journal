<?php

declare(strict_types=1);

namespace Tests\Unit\Web;

use App\Declarations\Page;
use App\Navigation\Enums\Icon;
use App\Support\ClientDeclarations;
use App\Support\DomainEntry;
use InvalidArgumentException;
use Tests\Fixtures\ClientDeclarations\Library\BooksPageData;
use Tests\Fixtures\ClientDeclarations\Library\Http\Pages\BooksPageBuilder;
use Tests\Fixtures\ClientDeclarations\Library\LibraryDomain;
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
                    ->pageType(BooksPageData::class)
                    ->pageBuilder(BooksPageBuilder::class)
                    ->declaredLayout()
                    ->finish()->at(''),
            ]),
        ]));
    }

    public function test_the_declared_and_the_guest_layout_are_both_found(): void
    {
        $finder = $this->app->make('inertia.view-finder');

        $this->assertStringEndsWith('resources/js/pages/layout/DeclaredLayout.vue', $finder->find('layout/DeclaredLayout'));
        $this->assertStringEndsWith('resources/js/pages/layout/GuestLayout.vue', $finder->find('layout/GuestLayout'));
    }

    public function test_the_page_entry_is_the_component_file_from_the_project_root(): void
    {
        $finder = $this->app->make('inertia.view-finder');

        $this->assertSame('resources/js/pages/layout/GuestLayout.vue', $finder->entry('layout/GuestLayout'));
        $this->assertSame('resources/js/pages/layout/DeclaredLayout.vue', $finder->entry('layout/DeclaredLayout'));
    }

    public function test_an_unknown_component_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make('inertia.view-finder')->find('nowhere/Missing');
    }
}
