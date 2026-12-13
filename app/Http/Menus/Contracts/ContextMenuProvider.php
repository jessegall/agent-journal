<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

/**
 * A domain that has menus of its own.
 */
interface ContextMenuProvider
{
    /**
     * The domain's menus.
     *
     * @return list<class-string<ContextMenu>>
     */
    public function contextMenus(): array;
}
