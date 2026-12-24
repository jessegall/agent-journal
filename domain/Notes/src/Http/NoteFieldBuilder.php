<?php

declare(strict_types=1);

namespace Domain\Notes\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Notes\Models\Note;
use Domain\Notes\Support\NoteProjectFinder;

/**
 * The fields of a note's dialog, the same for a new one and for one that is edited.
 */
final readonly class NoteFieldBuilder
{
    /**
     * How many lines of the text the form shows.
     */
    private const int TEXT_LINES = 8;

    public function __construct(private NoteProjectFinder $projects) {}

    /**
     * Empty fields, with the project chosen, or the newest one when none is.
     *
     * @param  Option<string>  $projectId
     * @return list<CreationFieldData>
     */
    public function emptyFor(Option $projectId = new None()): array
    {
        $projects = $this->projects->choices();

        $newest = Option::fromValue($projects[0] ?? null)
            ->map(static fn (CreationOptionData $choice): string => $choice->value);

        return self::fieldsOf($projects, $projectId->orElse($newest));
    }

    /**
     * The fields with what the note holds.
     *
     * @param  Note  $note
     * @return list<CreationFieldData>
     */
    public function filledFrom(Note $note): array
    {
        $projectId = Option::fromValue($note->project_id->getOrElse(null));

        return self::fieldsOf($this->projects->choices(), $projectId, new Some($note->title), new Some($note->text));
    }

    /**
     * The title, the text and the project.
     *
     * @param  list<CreationOptionData>  $projects
     * @param  Option<string>  $projectId
     * @param  Option<string>  $title
     * @param  Option<string>  $text
     * @return list<CreationFieldData>
     */
    private static function fieldsOf(
        array $projects,
        Option $projectId = new None(),
        Option $title = new None(),
        Option $text = new None(),
    ): array {
        return [
            CreationFieldData::text('title', __('notes.fields.title'), new None(), $title),
            CreationFieldData::multiline('text', __('notes.fields.text'), '', $text)->withLineCount(self::TEXT_LINES),
            CreationFieldData::choice('project', __('notes.fields.project'), $projects, $projectId),
        ];
    }
}
