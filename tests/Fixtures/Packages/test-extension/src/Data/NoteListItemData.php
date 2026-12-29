<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\TestExtension\Models\Note;

/**
 * A note as an item in the extension's list.
 */
final class NoteListItemData extends ListPageItemData
{
    /**
     * The note's title and link to its list.
     */
    public static function fromNote(Note $note): ListPageItemData
    {
        return self::atRoute($note->id, $note->title, Icon::Lines, 'test-notes.index');
    }
}
