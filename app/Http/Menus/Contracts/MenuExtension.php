<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;

/**
 * What a domain adds to the menu of another owner, a record's menu included.
 */
interface MenuExtension
{
    /**
     * The key of the menu it adds to, such as record.
     */
    public static function menuKey(): string;

    /**
     * The menu with what it adds, for the subject and the actor of the request.
     */
    public function addTo(MenuData $menu, MenuRequest $request): MenuData;
}
