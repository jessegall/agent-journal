<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

/**
 * A menu the page opens on a mark, such as the menu of a record.
 */
interface ContextMenu
{
    /**
     * The first part of the mark of the menu, such as record.
     */
    public static function key(): string;
}
