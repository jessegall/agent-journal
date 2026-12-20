<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextMenuKeys;

use App\Http\Menus\Attributes\ContextMenu;

/**
 * The menu of a note.
 */
#[ContextMenu(self::KEY)]
final readonly class SecondNoteMenu
{
    /**
     * The key of the menu.
     */
    public const string KEY = 'notes.entry';
}
