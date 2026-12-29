<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Notes\Models\Note;
use Illuminate\Container\Container;

/**
 * A note as the reader beside its list shows it, built from the model.
 */
final class NoteReaderData extends RecordReaderData
{
    /**
     * The note with its text, and its project, who added it and who changed it last beside it.
     */
    public static function fromNote(Note $note): RecordReaderData
    {
        $names = Container::getInstance()->make(ActorNameReader::class);
        $project = __('notes.reader.project');
        $added = __('notes.reader.added');

        $reader = self::titled($note->title)
            ->withIcon(Icon::Note)
            ->withMeta(__('notes.reader.meta', ['number' => $note->number]))
            ->withMarkdownBody($note->text)
            ->withField($project, $note->projectName())
            ->withField(__('notes.reader.added_by'), $names->nameOrGone($note->actor_id))
            ->withTimeField($added, $note->created_at->toImmutable())
            ->withTitleLine([$project, $added]);

        foreach ($note->changed_by_actor_id as $changedBy) {
            $changed = __('notes.reader.changed');

            return $reader
                ->withField(__('notes.reader.changed_by'), $names->nameOrGone($changedBy))
                ->withTimeField($changed, $note->updated_at->toImmutable())
                ->withTitleLine([$project, $changed]);
        }

        return $reader;
    }
}
