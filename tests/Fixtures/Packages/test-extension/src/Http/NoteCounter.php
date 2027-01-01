<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\NavigationCount;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\TestExtension\Events\TestNoteEvent;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * Behind the page of the notes, how many notes of the viewer ask something and so wait.
 */
#[ReloadSignal(TestNoteEvent::class)]
final readonly class NoteCounter implements NavigationCountSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return ['test-notes.index'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countsFor(Actor $viewer): array
    {
        $count = Note::query()->forActor($viewer)->waiting()->count();

        return ['test-notes.index' => new NavigationCount(
            $count,
            waitsOnViewer: true,
            hint: new Some(trans_choice('test_extension.navigation.waiting', $count)),
        )];
    }
}
