<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Contracts\SidebarGroupProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Declarations\SidebarGroup;
use App\Http\Navigation\Enums\Icon;
use App\Domains\Domain;
use App\Support\NamespaceExports;

/**
 * A fixture domain with a list page, a record page offering a slot, an action, nested navigation and its own sidebar
 * group.
 */
final class LibraryDomain extends Domain implements NavigationProvider, SidebarGroupProvider
{
    public function description(): string
    {
        return 'A fixture domain that declares pages and navigation.';
    }

    public function requires(): array
    {
        return [];
    }

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }

    public function sidebarGroups(): array
    {
        return [SidebarGroup::make('work', 'Work')];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('books', 'Books', 'library.books', Icon::Documents, group: 'library.work', position: 100)
                ->count(BookCount::class)
                ->children([
                    NavigationItem::link('first-book', 'First book', 'library.book', values: ['book' => '1']),
                    NavigationItem::heading('shelves', 'Shelves', childrenResolver: BookcaseItems::class),
                ]),
        ];
    }
}
