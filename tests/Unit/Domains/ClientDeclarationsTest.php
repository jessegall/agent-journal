<?php

declare(strict_types=1);

namespace Tests\Unit\Domains;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Declarations\SidebarGroup;
use App\Http\Navigation\Exceptions\ClientKeyInvalid;
use App\Http\Navigation\Exceptions\InvalidNavigationDeclaration;
use App\Support\ClientDeclarationSet;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseItem;
use Tests\Fixtures\ClientDeclarations\Library\LibraryDomain;
use Tests\Fixtures\Domains\Books\BooksDomain;

/**
 * The declarations of every installed domain are checked together at start-up and qualified with each domain's key.
 */
final class ClientDeclarationsTest extends TestCase
{
    public function test_installed_domains_contribute_qualified_navigation(): void
    {
        $declarations = DomainRegistry::from(
            [LibraryDomain::class, BooksDomain::class],
        )->clientDeclarations();

        [$root] = $declarations->navigation();
        $this->assertSame(['library.books', 'library.first-book', 'library.shelves'], $root->keys());
        $this->assertSame('library.book', $root->children[0]->routeName);
        $this->assertNull($root->children[1]->routeName);
    }

    public function test_a_domain_that_declares_nothing_contributes_nothing(): void
    {
        $declarations = DomainRegistry::from([BooksDomain::class])->clientDeclarations();

        $this->assertSame([], $declarations->navigation());
    }

    public function test_dynamic_children_are_checked_like_declared_ones(): void
    {
        $declarations = DomainRegistry::from([LibraryDomain::class])->clientDeclarations();
        $shelves = $declarations->navigation()[0]->children[1];

        $children = $declarations->childrenOf($shelves, new BookcaseItem()->children());

        $this->assertSame(['library.bookcase-1'], array_map(fn ($child) => $child->key, $children));
    }

    public function test_a_key_that_names_its_domain_is_refused(): void
    {
        $this->expectExceptionObject(ClientKeyInvalid::notLocal('Library', 'navigation', 'library.books'));

        $this->check(navigation: [NavigationItem::link('library.books', 'Books', 'library.books')]);
    }

    public function test_a_root_joining_a_sidebar_group_nobody_declares_is_refused_until_its_owner_declares_it(): void
    {
        $books = NavigationItem::link('books', 'Books', 'library.books', group: 'library.work');

        try {
            $this->check(navigation: [$books]);
            $this->fail('A root joining an undeclared group was accepted.');
        } catch (InvalidNavigationDeclaration $refusal) {
            $this->assertEquals(InvalidNavigationDeclaration::groupMissing('library.books', 'library.work'), $refusal);
        }

        $declarations = ClientDeclarationSet::check([
            DomainEntry::fromClass(LibraryDomain::class)->declaring(
                navigation: [$books],
                sidebarGroups: [SidebarGroup::make('work', 'Work')],
            ),
        ]);

        $this->assertSame('Work', $declarations->sidebarGroup('library.work')->label);
    }

    /**
     * @param  list<NavigationItem>  $navigation
     */
    private function check(array $navigation = []): ClientDeclarationSet
    {
        return ClientDeclarationSet::check([DomainEntry::fromClass(LibraryDomain::class)->declaring(navigation: $navigation)]);
    }
}
