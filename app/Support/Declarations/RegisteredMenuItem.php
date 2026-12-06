<?php

declare(strict_types=1);

namespace App\Support\Declarations;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\MenuItem;
use App\Support\Declarations\Exceptions\InvalidMenuDeclaration;
use App\Support\Resolver\Contracts\Resolver;

/**
 * A checked menu item of an installed domain: its full key, the menu it joins, and the route it opens or sends.
 */
final readonly class RegisteredMenuItem
{
    private function __construct(
        public DomainClient $owner,
        public MenuItem $menuItem,
        public string $key,
        public RegisteredMenu $menu,
    ) {}

    /**
     * @param  array<string, RegisteredMenu>  $menus  by full key
     */
    public static function of(DomainClient $owner, MenuItem $item, array $menus): self
    {
        $key = $owner->fullKey('menu item', $item->key);

        if (! array_key_exists($item->menu, $menus)) {
            throw InvalidMenuDeclaration::menuMissing($owner->name, $key, $item->menu);
        }

        if ($item->visibility !== null) {
            $owner->assertImplements($key, $item->visibility, VisibilityCheck::class);
        }

        if ($item->choice !== null) {
            self::assertSubjectChoice($owner, $key, $item->choice, $menus[$item->menu]);
        }

        return new self($owner, $item, $key, $menus[$item->menu]);
    }

    /**
     * A subject item joins only a menu that opens on a subject, and its choice is made by a resolver.
     *
     * @param  class-string  $choice
     */
    private static function assertSubjectChoice(
        DomainClient $owner,
        string $key,
        string $choice,
        RegisteredMenu $menu,
    ): void {
        if ($menu->subject === null) {
            throw InvalidMenuDeclaration::subjectMissing($owner->name, $key, $menu->key);
        }

        $owner->assertImplements($key, $choice, Resolver::class);
    }

    /**
     * The checks an actor must pass to see the item.
     *
     * @return list<class-string<VisibilityCheck>>
     */
    public function visibilityChecks(): array
    {
        return array_filter([$this->menuItem->visibility]);
    }
}
