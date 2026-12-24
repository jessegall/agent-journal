<?php

declare(strict_types=1);

namespace Domain\Notes\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Notes\Data\NoteCardData;
use Domain\Notes\Events\NoteEvent;
use Domain\Notes\Models\Note;
use Override;

/**
 * The card of a note, read for all given notes at once.
 */
#[ReloadSignal(NoteEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Note::class, NoteCardData::class, isOfferedForDock: true)]
final readonly class NoteCard extends RecordCard
{
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        return Note::query()->withProject()->findMany($recordIds);
    }
}
