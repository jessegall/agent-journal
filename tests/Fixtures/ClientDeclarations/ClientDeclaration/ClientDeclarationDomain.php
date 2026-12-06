<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Contracts\SidebarGroupProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Declarations\SidebarGroup;
use App\Http\Navigation\Enums\Icon;

/**
 * A fixture domain with a list page, a record page offering a slot, an action, nested navigation and its own sidebar
 * group.
 */
final class ClientDeclarationDomain extends Domain implements NavigationProvider, SidebarGroupProvider
{
    public function description(): string
    {
        return 'A fixture domain that declares pages and navigation.';
    }

    public function requires(): array
    {
        return [];
    }

    public function sidebarGroups(): array
    {
        return [SidebarGroup::make('work', 'Work')];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('records', 'Records', 'client-declaration.records', Icon::Documents, group: 'client-declaration.work', position: 100)
                ->count(NavigationItemCount::class)
                ->children([
                    NavigationItem::link('first-record', 'First record', 'client-declaration.record', values: ['record' => '1']),
                    NavigationItem::heading('children', 'Children', childrenResolver: NavigationChildProvider::class),
                ]),
        ];
    }
}
