<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use App\Engine\Records\RecordReference;
use App\Engine\Records\WaitingQuerySource;
use Domain\TestExtension\Events\NoteEvent;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * The notes that end in a question mark, which wait for the user they belong to.
 *
 * @extends WaitingQuerySource<Note>
 */
#[ForRecord(Note::class)]
#[ReloadSignal(NoteEvent::class)]
final readonly class WaitingNoteSource extends WaitingQuerySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waiting(): ModelQuery
    {
        return Note::query()->whereLike('title', '%?');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery
    {
        return $waiting->forActorIds($viewer->actorIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function entryOf(RootModel $record): WaitingRecord
    {
        return new WaitingRecord(
            RecordReference::of($record),
            $record->title,
            route('test-notes.index'),
            $record->created_at,
            new None(),
            new Some($record->actor_id),
        );
    }
}
