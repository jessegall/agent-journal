<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Notes\Models\Note;

/**
 * A note as an item of its list, built from the model.
 */
final class NoteListItemData extends ListPageItemData
{
    /**
     * The note with its project and the start of what it says, linking to its page.
     */
    public static function fromNote(Note $note): ListPageItemData
    {
        $line = implode(' · ', [...$note->findProjectName(), $note->firstLine()]);

        return self::atRoute($note->id, $note->title, Icon::Note, 'notes.show')->withLine($line);
    }
}
