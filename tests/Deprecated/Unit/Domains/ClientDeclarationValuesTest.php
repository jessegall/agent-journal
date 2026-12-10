<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Domains;

use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Navigation\Exceptions\InvalidNavigationDeclaration;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\AddFixtureRecord;
use ValueError;

/**
 * The values a domain declares its navigation with: immutable, typed, and refused at once when
 * they cannot be right on their own.
 */
final class ClientDeclarationValuesTest extends TestCase
{
    public function test_navigation_nests_static_children_with_query_values_and_a_children_reader(): void
    {
        $plans = NavigationItem::link('list', 'Plans', 'plans.list', Icon::Plan, group: 'web.work', position: 200)
            ->count(AddFixtureRecord::class)
            ->children([
                NavigationItem::link('open', 'Open', 'plans.list', query: ['state' => 'open']),
                NavigationItem::link('closed', 'Closed', 'plans.list', query: ['state' => 'closed']),
            ]);
        $collections = NavigationItem::heading('collections', 'Collections', childrenResolver: AddFixtureRecord::class);

        $this->assertSame('plans.list', $plans->route);
        $this->assertSame('web.work', $plans->group);
        $this->assertSame(['open', 'closed'], array_map(fn (NavigationItem $child) => $child->key, $plans->children));
        $this->assertSame(['state' => 'open'], $plans->children[0]->queryValues);
        $this->assertSame('plans.list', $plans->children[0]->route);
        $this->assertNull($collections->route);
        $this->assertSame(AddFixtureRecord::class, $collections->childrenResolver);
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

    public function test_a_child_with_a_group_is_refused(): void
    {
        $this->expectExceptionObject(InvalidNavigationDeclaration::rootOnlyOnChild('list', 'settings'));

        NavigationItem::link('list', 'Plans', 'plans.list')
            ->children([NavigationItem::link('settings', 'Settings', 'settings.settings', group: 'general')]);
    }

    public function test_an_icon_the_host_does_not_draw_is_refused(): void
    {
        $this->assertSame(Icon::Documents, Icon::from('document'));

        $this->expectException(ValueError::class);

        Icon::from('rocket');
    }
}
