<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\PageVisibility;
use App\Engine\Domains\Contracts\ViewerPages;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\TestExtension\Events\TestNoteEvent;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * A user with a note titled Focus sees no chats, no skills and no list of the notes of that title, and finds the
 * documents only by their address and in the search.
 */
#[ReloadSignal(TestNoteEvent::class)]
final readonly class NotesVisibility implements PageVisibility
{
    public const string FOCUS = 'Focus';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pagesFor(Actor $viewer): ViewerPages
    {
        $isFocused = Note::query()->forActor($viewer)->titled(self::FOCUS)->exists();

        return new NotesPageFilter($isFocused);
    }
}
