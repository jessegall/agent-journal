<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Client;

use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\Menu;
use App\Deprecated\Http\Navigation\Declarations\MenuItem;
use App\Deprecated\Http\Navigation\Exceptions\ClientResolverInvalid;
use App\Deprecated\Support\ClientDeclarationSet;
use App\Deprecated\Support\Declarations\Exceptions\InvalidMenuDeclaration;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\MenuActionResolver;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\MenuRecordFixture;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\MenuRecordResolver;

/**
 * A record menu that opens on a subject is checked at start-up: its subject is read by a resolver, an item built from
 * the subject joins only such a menu with a resolver for its choice, and an item for a domain not installed is left
 * out while one naming an unknown menu of an installed domain is refused.
 */
final class MenuDeclarationsTest extends TestCase
{
    private const string NAMESPACE = 'Tests\\Fixtures\\ClientDeclarations\\ClientDeclaration';

    public function test_a_subject_menu_and_its_subject_item_are_registered_with_member_settings(): void
    {
        $menu = Menu::record('record', 'Record actions', 'record')
            ->forSubject('record', MenuRecordFixture::class, MenuRecordResolver::class)
            ->admitInboxMembers()
            ->allowMemberItems(['client-declaration.edit']);
        $item = MenuItem::fromSubject('edit', 'Edit', 'client-declaration.record', MenuActionResolver::class);

        $declarations = ClientDeclarationSet::validate([$this->owner([$menu], [$item])]);
        $registered = $declarations->menu('client-declaration.record');

        $this->assertSame(MenuRecordResolver::class, $registered->subject?->resolver);
        $this->assertTrue($registered->admitsMembers);
        $this->assertSame(['client-declaration.edit'], $registered->memberItems);
        $this->assertSame(['client-declaration.edit'], array_map(fn ($each) => $each->key, $declarations->menuItems('client-declaration.record')));
    }

    public function test_a_subject_read_by_no_resolver_is_refused(): void
    {
        // @phpstan-ignore argument.type (the test hands a class that is no resolver, to see it refused)
        $menu = Menu::record('record', 'Record actions', 'record')->forSubject('record', MenuRecordFixture::class, MenuRecordFixture::class);

        $this->expectExceptionObject(ClientResolverInvalid::notA('client-declaration.record', MenuRecordFixture::class, Resolver::class));

        ClientDeclarationSet::validate([$this->owner([$menu], [])]);
    }

    public function test_a_subject_item_on_a_menu_without_a_subject_is_refused(): void
    {
        $menu = Menu::record('record', 'Record actions', 'record');
        $item = MenuItem::fromSubject('edit', 'Edit', 'client-declaration.record', MenuActionResolver::class);

        $this->expectExceptionObject(InvalidMenuDeclaration::subjectMissing('ClientDeclaration', 'client-declaration.edit', 'client-declaration.record'));

        ClientDeclarationSet::validate([$this->owner([$menu], [$item])]);
    }

    public function test_an_item_for_an_unknown_menu_is_refused(): void
    {
        $unknown = MenuItem::fromSubject('archive', 'Archive', 'client-declaration.missing', MenuActionResolver::class);

        $this->expectExceptionObject(InvalidMenuDeclaration::menuMissing('ClientDeclaration', 'client-declaration.archive', 'client-declaration.missing'));

        ClientDeclarationSet::validate([$this->owner([], [$unknown])]);
    }

    /**
     * @param  list<Menu>  $menus
     * @param  list<MenuItem>  $items
     */
    private function owner(array $menus, array $items): DomainClient
    {
        return DomainClient::declaring('ClientDeclaration', self::NAMESPACE, __DIR__, menus: $menus, menuItems: $items);
    }
}
