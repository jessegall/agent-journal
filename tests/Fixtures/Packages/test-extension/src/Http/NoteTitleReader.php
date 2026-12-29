<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationRow;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\TestExtension\Events\NoteEvent;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * A row in the side navigation for each title the notes of the viewer have, with how many of them have it.
 */
#[ReloadSignal(NoteEvent::class)]
final readonly class NoteTitleReader implements NavigationRowSource
{
    public const string KEY = 'test-notes.titles';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rowsFor(Actor $viewer): array
    {
        return Note::query()
            ->titleCountsFor($viewer)
            ->limit(NavigationRow::LIMIT + 1)
            ->get()
            ->map(static fn (Note $note): NavigationRow => new NavigationRow(
                $note->title,
                new ExtensionIcon('test-extension:note'),
                'test-notes.index',
                ['title' => $note->title],
                new Some((int) $note->note_count),
            ))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listRoute(): string
    {
        return 'test-notes.index';
    }
}
