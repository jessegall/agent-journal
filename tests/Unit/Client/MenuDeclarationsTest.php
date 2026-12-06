<?php

declare(strict_types=1);

namespace Tests\Unit\Client;

use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Exceptions\ClientResolverInvalid;
use App\Support\ClientDeclarationSet;
use App\Support\Declarations\Exceptions\InvalidMenuDeclaration;
use App\Support\Resolver\Contracts\Resolver;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseSubject;
use Tests\Fixtures\ClientDeclarations\Library\BookcaseSubjectResolver;
use Tests\Fixtures\ClientDeclarations\Library\LendChoiceResolver;

/**
 * A record menu that opens on a subject is checked at start-up: its subject is read by a resolver, an item built from
 * the subject joins only such a menu with a resolver for its choice, and an item for a domain not installed is left
 * out while one naming an unknown menu of an installed domain is refused.
 */
final class MenuDeclarationsTest extends TestCase
{
    private const string NAMESPACE = 'Tests\\Fixtures\\ClientDeclarations\\Library';

    public function test_a_subject_menu_and_its_subject_item_are_registered_with_member_settings(): void
    {
        $menu = Menu::record('bookcase', 'Bookcase actions', 'bookcase')
            ->forSubject('bookcase', BookcaseSubject::class, BookcaseSubjectResolver::class)
            ->admitInboxMembers()
            ->allowMemberItems(['library.lend']);
        $item = MenuItem::fromSubject('lend', 'Lend', 'library.bookcase', LendChoiceResolver::class);

        $declarations = ClientDeclarationSet::check([$this->owner([$menu], [$item])]);
        $registered = $declarations->menu('library.bookcase');

        $this->assertSame(BookcaseSubjectResolver::class, $registered->subject?->resolver);
        $this->assertTrue($registered->admitsMembers);
        $this->assertSame(['library.lend'], $registered->memberItems);
        $this->assertSame(['library.lend'], array_map(fn ($each) => $each->key, $declarations->menuItems('library.bookcase')));
    }

    public function test_a_subject_read_by_no_resolver_is_refused(): void
    {
        // @phpstan-ignore argument.type (the test hands a class that is no resolver, to see it refused)
        $menu = Menu::record('bookcase', 'Bookcase actions', 'bookcase')->forSubject('bookcase', BookcaseSubject::class, BookcaseSubject::class);

        $this->expectExceptionObject(ClientResolverInvalid::notA('library.bookcase', BookcaseSubject::class, Resolver::class));

        ClientDeclarationSet::check([$this->owner([$menu], [])]);
    }

    public function test_a_subject_item_on_a_menu_without_a_subject_is_refused(): void
    {
        $menu = Menu::record('bookcase', 'Bookcase actions', 'bookcase');
        $item = MenuItem::fromSubject('lend', 'Lend', 'library.bookcase', LendChoiceResolver::class);

        $this->expectExceptionObject(InvalidMenuDeclaration::subjectMissing('Library', 'library.lend', 'library.bookcase'));

        ClientDeclarationSet::check([$this->owner([$menu], [$item])]);
    }

    public function test_an_item_for_a_domain_not_installed_is_left_out_and_one_for_an_unknown_menu_is_refused(): void
    {
        $absent = MenuItem::fromSubject('lend', 'Lend', 'archive.box', LendChoiceResolver::class)
            ->whenOwnerInstalled('Archive');
        $unknown = MenuItem::fromSubject('borrow', 'Borrow', 'library.missing', LendChoiceResolver::class)
            ->whenOwnerInstalled('Library');

        $declarations = ClientDeclarationSet::check([$this->owner([], [$absent])]);

        $this->assertSame([], $declarations->menuItems('archive.box'));
        $this->expectExceptionObject(InvalidMenuDeclaration::menuMissing('Library', 'library.borrow', 'library.missing'));

        ClientDeclarationSet::check([$this->owner([], [$unknown])]);
    }

    /**
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $items
     */
    private function owner(array $menus, array $items): DomainClient
    {
        return DomainClient::declaring('Library', self::NAMESPACE, __DIR__, menus: $menus, menuItems: $items);
    }
}
