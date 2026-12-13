<?php

declare(strict_types=1);

namespace Tests\Fixtures\ContextMenuKeys;

use App\Http\Menus\Contracts\ContextMenu;
use Override;

/**
 * The menu of a note.
 */
final readonly class SecondNoteMenu implements ContextMenu
{
    public const string KEY = 'notes.entry';

    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }
}
