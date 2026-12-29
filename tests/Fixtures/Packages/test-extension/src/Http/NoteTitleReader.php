<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationMark;
use App\Engine\Domains\NavigationRow;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\TestExtension\Events\NoteEvent;
use Domain\TestExtension\Models\Note;
use Illuminate\Support\Collection;
use Override;

/**
 * A row in the side navigation for each title the notes of the viewer have, with how many of them have it, and under one
 * that several notes have, a row for each. A title that asks something waits.
 */
#[ReloadSignal(NoteEvent::class)]
final readonly class NoteTitleReader implements NavigationRowSource
{
    public const string KEY = 'test-notes.titles';

    /**
     * The most notes that get a row of their own.
     */
    private const int MOST_NOTES = 200;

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
        $titles = Note::query()->titleCountsFor($viewer)->limit(NavigationRow::LIMIT + 1)->get();
        $names = array_values($titles->map(static fn (Note $title): string => $title->title)->all());
        $notes = Note::query()->titledAmong($viewer, $names)->limit(self::MOST_NOTES)->get();
        $byTitle = $notes->groupBy('title');

        return $titles
            ->map(fn (Note $title): NavigationRow => $this->rowOf($title, $byTitle->get($title->title, new Collection())))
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

    /**
     * The row of a title, with the rows of its notes when it has more than one.
     *
     * @param  Note  $title
     * @param  Collection<int, Note>  $notes
     */
    private function rowOf(Note $title, Collection $notes): NavigationRow
    {
        $count = (int) $title->note_count;
        $rows = $count > 1 ? array_values($notes->values()->map($this->noteRowAt(...))->all()) : [];

        return new NavigationRow(
            $title->title,
            new ExtensionIcon('test-extension:note'),
            'test-notes.index',
            ['title' => $title->title],
            new Some($count),
            $rows,
            str_ends_with($title->title, '?') ? new Some(NavigationMark::Queued) : new None(),
        );
    }

    /**
     * The row of one note among those of its title.
     */
    private function noteRowAt(Note $note, int $place): NavigationRow
    {
        return new NavigationRow(
            __('test_extension.navigation.note', ['number' => $place + 1]),
            new ExtensionIcon('test-extension:note'),
            'test-notes.index',
            ['title' => $note->title, 'note' => $note->id],
        );
    }
}
