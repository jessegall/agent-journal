<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Engine\Domains\NavigationMark;
use App\Engine\Domains\NavigationRow;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\TestExtension\Events\TestNoteEvent;
use Domain\TestExtension\Models\Note;
use Illuminate\Support\Collection;
use Override;

/**
 * An item in the side navigation for each title the notes of the viewer have, with how many of them have it, and under
 * one that several notes have, an item for each. A title that asks something waits.
 */
#[ReloadSignal(TestNoteEvent::class)]
final readonly class NoteTitleSource implements NavigationRowSource
{
    public const string KEY = 'test-notes.titles';

    /**
     * The most notes that get an item of their own.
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
    public function rowsFor(Actor $viewer, int $offset = 0): array
    {
        $titles = Note::query()->titleCountsFor($viewer)->slice($offset, NavigationRow::LIMIT + 1)->get();

        return $titles->map($this->itemOf(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withChildren(Actor $viewer, array $rows): array
    {
        $names = array_map(static fn (NavigationRow $item): string => $item->label, $rows);
        $notes = Note::query()->titledAmong($viewer, $names)->limit(self::MOST_NOTES)->get();
        $byTitle = $notes->toBase()->groupBy('title');

        return array_map($this->withNotes(?, $byTitle), $rows);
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
     * The item of a title.
     *
     * @param  Note  $title
     * @return NavigationRow
     */
    private function itemOf(Note $title): NavigationRow
    {
        $icon = new ExtensionIcon('test-extension:note');
        $count = new Some((int) $title->note_count);
        $isQuestion = str_ends_with($title->title, '?');

        return new NavigationRow(
            $title->title,
            $icon,
            'test-notes.index',
            ['title' => $title->title],
            $count,
            mark: Option::when($isQuestion, NavigationMark::Queued),
        );
    }

    /**
     * The item of a title with those of its notes under it, when it has more than one.
     *
     * @param  NavigationRow  $item
     * @param  Collection<array-key, Collection<int, Note>>  $byTitle
     * @return NavigationRow
     */
    private function withNotes(NavigationRow $item, Collection $byTitle): NavigationRow
    {
        if ($item->count->getOrElse(0) <= 1) {
            return $item;
        }

        $notes = $byTitle->get($item->label, new Collection());
        $rows = $notes->values()->map($this->noteItemAt(...))->values()->all();

        return new NavigationRow(
            $item->label,
            $item->icon,
            $item->routeName,
            $item->parameters,
            $item->count,
            $rows,
            $item->mark,
            $item->hint,
        );
    }

    /**
     * The item of one note among those of its title.
     */
    private function noteItemAt(Note $note, int $position): NavigationRow
    {
        return new NavigationRow(
            __('test_extension.navigation.note', ['number' => $position + 1]),
            new ExtensionIcon('test-extension:note'),
            'test-notes.index',
            [
                'title' => $note->title,
                'note' => $note->id,
            ],
        );
    }
}
