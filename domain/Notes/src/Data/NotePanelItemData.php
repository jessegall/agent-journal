<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Notes\Models\Note;

/**
 * A note as an item of the notes beside a chat, built from the model.
 */
final class NotePanelItemData extends PanelItemData
{
    /**
     * The note with its number, and its project and the start of what it says below its title.
     */
    public static function fromNote(Note $note): PanelItemData
    {
        $line = implode(' · ', [...$note->findProjectName(), $note->firstLine()]);

        return self::atRoute($note->id, $note->title, Icon::Note, 'notes.show')
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($note)))
            ->withLine($line)
            ->withNumber($note->number);
    }
}
