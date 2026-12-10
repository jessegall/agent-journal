<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Domains;

use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Deprecated\Http\Navigation\Declarations\SidebarGroup;
use App\Deprecated\Http\Navigation\Exceptions\ClientKeyInvalid;
use App\Deprecated\Http\Navigation\Exceptions\InvalidNavigationDeclaration;
use App\Deprecated\Support\ClientDeclarationSet;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\ClientDeclarationDomain;
use Tests\Fixtures\ClientDeclarations\ClientDeclaration\NavigationChildProvider;
use Tests\Fixtures\Domains\Migration\MigrationDomain;

/**
 * The declarations of every installed domain are checked together at start-up and qualified with each domain's key.
 */
final class ClientDeclarationsTest extends TestCase
{
    public function test_installed_domains_contribute_qualified_navigation(): void
    {
        $declarations = DomainRegistry::from(
            [ClientDeclarationDomain::class, MigrationDomain::class],
        )->clientDeclarations();

        [$root] = $declarations->navigation();
        $this->assertSame(['client-declaration.records', 'client-declaration.first-record', 'client-declaration.children'], $root->keys());
        $this->assertSame('client-declaration.record', $root->children[0]->routeName);
        $this->assertNull($root->children[1]->routeName);
    }

    public function test_a_domain_that_declares_nothing_contributes_nothing(): void
    {
        $declarations = DomainRegistry::from([MigrationDomain::class])->clientDeclarations();

        $this->assertSame([], $declarations->navigation());
    }

    public function test_dynamic_children_are_checked_like_declared_ones(): void
    {
        $declarations = DomainRegistry::from([ClientDeclarationDomain::class])->clientDeclarations();
        $children = $declarations->navigation()[0]->children[1];

        $children = $declarations->childrenOf($children, new NavigationChildProvider()->children());

        $this->assertSame(['client-declaration.record-1'], array_map(fn ($child) => $child->key, $children));
    }

    public function test_a_key_that_names_its_domain_is_refused(): void
    {
        $this->expectExceptionObject(ClientKeyInvalid::notLocal('ClientDeclaration', 'navigation', 'client-declaration.records'));

        $this->validate(navigation: [NavigationItem::link('client-declaration.records', 'Books', 'client-declaration.records')]);
    }

    public function test_a_root_joining_a_sidebar_group_nobody_declares_is_refused_until_its_owner_declares_it(): void
    {
        $records = NavigationItem::link('records', 'Books', 'client-declaration.records', group: 'client-declaration.work');

        try {
            $this->validate(navigation: [$records]);
            $this->fail('A root joining an undeclared group was accepted.');
        } catch (InvalidNavigationDeclaration $refusal) {
            $this->assertEquals(InvalidNavigationDeclaration::groupMissing('client-declaration.records', 'client-declaration.work'), $refusal);
        }

        $declarations = ClientDeclarationSet::validate([
            DomainEntry::fromClass(ClientDeclarationDomain::class)->declaring(
                navigation: [$records],
                sidebarGroups: [SidebarGroup::make('work', 'Work')],
            ),
        ]);

        $this->assertSame('Work', $declarations->sidebarGroup('client-declaration.work')->label);
    }

    /**
     * @param  list<NavigationItem>  $navigation
     */
    private function validate(array $navigation = []): ClientDeclarationSet
    {
        return ClientDeclarationSet::validate([DomainEntry::fromClass(ClientDeclarationDomain::class)->declaring(navigation: $navigation)]);
    }
}
