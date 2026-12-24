<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;
use Domain\Notes\Commands\UpdateNote\UpdateNoteCommand;
use Domain\Notes\Http\NoteFieldBuilder;
use Domain\Notes\Models\Note;
use Illuminate\Container\Container;

/**
 * A note's actions in its list item's menu and on its reader, built from the model.
 */
final class NoteActionsData extends RecordActionsData
{
    /**
     * Editing the note, then deleting it.
     */
    public static function fromNote(Note $note): RecordActionsData
    {
        return self::of([])
            ->withForm(__('notes.actions.edit'), self::editFormOf($note), new Some(Icon::Edit))
            ->withDeleteAction(self::deletionOf($note));
    }

    /**
     * The dialog that edits the note.
     */
    private static function editFormOf(Note $note): CreationFormData
    {
        $dialog = DialogReferenceData::to(UpdateNoteCommand::class);
        $fields = Container::getInstance()->make(NoteFieldBuilder::class)->filledFrom($note);
        $address = ReaderActionAddress::of(UpdateNoteCommand::class, $note->id);

        return CreationFormData::of(
            $dialog,
            __('notes.actions.edit'),
            $fields,
            __('core.frontend.words.save'),
            $address,
        );
    }

    /**
     * Deleting the note, which its title confirms.
     */
    private static function deletionOf(Note $note): PageActionData
    {
        $question = __('notes.actions.delete_question');
        $notice = __('notes.actions.deleted');
        $action = PageActionData::deleteThrough(DeleteNoteCommand::class, $note->id, $question, $notice);

        return $action->named(__('notes.actions.delete'))
            ->withIcon(Icon::Delete)
            ->withConfirmLine($note->title)
            ->withConfirmLabel(__('core.frontend.words.delete'));
    }
}
