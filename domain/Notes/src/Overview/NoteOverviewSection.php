<?php

declare(strict_types=1);

namespace Domain\Notes\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\RecordOwnerFilter;
use Domain\Notes\Models\Note;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * The notes of the project an agent works in, in its overview: the last changed ones, and how to find the others.
 */
final readonly class NoteOverviewSection implements OverviewSection
{
    public function __construct(private WorkingProjectReader $projects, private RecordOwnerFilter $owners) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('notes.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 400;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->projects->projectOf($actor->actorId())->map($this->linesOf(?, $actor->actorId()))->getOrElse([]);
    }

    /**
     * The notes of the project the actor finds that changed last; none for a project without them.
     *
     * @param  string  $projectId
     * @param  string  $actorId
     * @return list<string>
     */
    private function linesOf(string $projectId, string $actorId): array
    {
        $notes = Note::query()->forProject($projectId)->lastChangedFirst();

        $this->owners->limit($notes, OwnerChoice::ofGroup(OwnerGroup::Mine), $actorId);

        return ShortList::ofQuery($notes, self::lineOf(...), 'notes.overview.left_out');
    }

    /**
     * The line that names the note, with the start of what it says.
     */
    private static function lineOf(Note $note): string
    {
        return __('notes.overview.note', [
            'id' => $note->id,
            'number' => $note->number,
            'title' => $note->title,
            'line' => $note->firstLine(),
        ]);
    }
}
