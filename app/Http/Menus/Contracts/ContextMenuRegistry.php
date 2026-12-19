<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Menus\MenuRequest;

/**
 * Every menu by its key, the core's and those the enabled domains add, with what the domains add to them.
 */
interface ContextMenuRegistry
{
    /**
     * The menu the request opens; none for an unknown key, a menu that comes with its page, or a subject the actor may not
     * open.
     *
     * @param  MenuRequest  $request
     * @return Option<MenuData>
     */
    public function open(MenuRequest $request): Option;

    /**
     * The menu with what the enabled domains add to menus of its key, each once.
     */
    public function withExtensions(MenuData $menu, MenuRequest $request): MenuData;

    /**
     * The answer to one opening of the menu a mark names, such as record/document:42; a mark without a key and a subject is
     * unavailable.
     */
    public function replyTo(string $opening, string $mark, Actor $actor): MenuReplyData;
}
