<?php

declare(strict_types=1);

namespace Tests\Unit\Domains;

use App\Declarations\ActionRoute;
use App\Declarations\Page;
use App\Declarations\PageActions;
use App\Declarations\PageLoaders;
use App\Navigation\Declarations\Loader;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Navigation\Exceptions\InvalidNavigationDeclaration;
use App\Settings\Enums\ActionMethod;
use App\Web\Creation\Exceptions\MissingFields;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\Library\AddBook;
use Tests\Fixtures\ClientDeclarations\Library\ShelfRowsLoader;
use Tests\Fixtures\Web\FixturePageController;
use ValueError;

/**
 * The values a domain declares its pages and navigation with: immutable, typed, and refused at once when
 * they cannot be right on their own.
 */
final class ClientDeclarationValuesTest extends TestCase
{
    public function test_a_pages_scoped_parts_are_the_parts_their_values_declare_in_the_order_added(): void
    {
        $page = Page::build()
            ->key('plan')
            ->title('Plan')
            ->icon(Icon::Plan)
            ->controller(FixturePageController::class)
            ->finish()
            ->actions(fn (PageActions $actions) => $actions
                ->get('read', AddBook::class, 'read')
                ->post('start', AddBook::class, 'start')
                ->patch('rename', AddBook::class, 'rename')
                ->delete('drop', AddBook::class, 'drop'))
            ->loaders(fn (PageLoaders $loaders) => $loaders->add('rows', ShelfRowsLoader::class));

        $this->assertEquals(
            [
                [
                    ActionRoute::get('read', AddBook::class, 'read'),
                    ActionRoute::post('start', AddBook::class, 'start'),
                    ActionRoute::patch('rename', AddBook::class, 'rename'),
                    ActionRoute::delete('drop', AddBook::class, 'drop'),
                ],
                [Loader::make('rows', ShelfRowsLoader::class)],
            ],
            [$page->actions, $page->loaders],
        );
    }

    public function test_a_parameterised_page_records_its_controller_and_actions(): void
    {
        $page = Page::build()
            ->key('plan')
            ->title('Plan')
            ->icon(Icon::Plan)
            ->controller(FixturePageController::class)
            ->finish()
            ->at('{plan}')
            ->actions(fn (PageActions $actions) => $actions->post('start', AddBook::class, 'start'));

        $this->assertSame('{plan}', $page->path);
        $this->assertSame(FixturePageController::class, $page->controller);
        $this->assertSame(
            [ActionMethod::Post, 'start', 'start'],
            [$page->actions[0]->method, $page->actions[0]->path, $page->actions[0]->name],
        );
    }

    public function test_a_page_starts_at_its_own_key_and_a_change_leaves_the_original_untouched(): void
    {
        $page = Page::build()
            ->key('list')
            ->title('Plans')
            ->icon(Icon::Plan)
            ->controller(FixturePageController::class)
            ->finish();
        $moved = $page->at('lists/{list}');

        $this->assertSame('', $page->path);
        $this->assertSame('lists/{list}', $moved->path);
    }

    public function test_a_page_without_a_controller_is_refused(): void
    {
        $this->expectExceptionObject(MissingFields::forType(Page::class, 'controller'));

        Page::build()
            ->key('list')
            ->title('Plans')
            ->icon(Icon::Plan)
            ->finish();
    }

    public function test_navigation_nests_static_children_with_query_values_and_a_children_reader(): void
    {
        $plans = NavigationItem::link('list', 'Plans', 'plans.list', Icon::Plan, group: 'web.work', position: 200)
            ->count(AddBook::class)
            ->children([
                NavigationItem::link('open', 'Open', 'plans.list', query: ['state' => 'open']),
                NavigationItem::link('closed', 'Closed', 'plans.list', query: ['state' => 'closed']),
            ]);
        $collections = NavigationItem::heading('collections', 'Collections', childrenResolver: AddBook::class);

        $this->assertSame('plans.list', $plans->route);
        $this->assertSame('web.work', $plans->group);
        $this->assertSame(['open', 'closed'], array_map(fn (NavigationItem $child) => $child->key, $plans->children));
        $this->assertSame(['state' => 'open'], $plans->children[0]->queryValues);
        $this->assertSame('plans.list', $plans->children[0]->route);
        $this->assertNull($collections->route);
        $this->assertSame(AddBook::class, $collections->childrenResolver);
    }

    public function test_an_item_with_nothing_to_open_is_refused(): void
    {
        $this->expectExceptionObject(InvalidNavigationDeclaration::nothingToOpen('empty'));

        NavigationItem::heading('empty', 'Empty');
    }

    public function test_route_values_must_be_strings(): void
    {
        $this->expectExceptionObject(InvalidNavigationDeclaration::valuesNotStrings('year', 'route'));

        NavigationItem::link('year', '2026', 'notes.collection', values: ['year' => 2026]);
    }

    public function test_a_child_with_a_group_or_at_the_bottom_is_refused(): void
    {
        $this->expectExceptionObject(InvalidNavigationDeclaration::rootOnlyOnChild('list', 'settings'));

        NavigationItem::link('list', 'Plans', 'plans.list')
            ->children([NavigationItem::link('settings', 'Settings', 'settings.settings')->atBottom()]);
    }

    public function test_an_icon_the_host_does_not_draw_is_refused(): void
    {
        $this->assertSame(Icon::Docs, Icon::from('docs'));

        $this->expectException(ValueError::class);

        Icon::from('rocket');
    }
}
