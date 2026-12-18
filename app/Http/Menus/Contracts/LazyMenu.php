<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;

/**
 * A menu the server reads only when it is opened.
 */
interface LazyMenu extends ContextMenu
{
    /**
     * The menu for what the request names; none when the actor cannot open it.
     *
     * @param  MenuRequest  $request
     * @return Option<MenuData>
     */
    public function open(MenuRequest $request): Option;
}
