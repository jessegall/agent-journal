<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

/**
 * A domain that adds to the menus of other owners.
 */
interface MenuAdditionProvider
{
    /**
     * The classes of what the domain adds to menus.
     *
     * @return list<class-string<MenuAddition>>
     */
    public function menuAdditions(): array;
}
