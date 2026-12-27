<?php

declare(strict_types=1);

namespace Domain\Notes\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\MarksRecord;
use Domain\Chat\Dto\RecordLine;
use Domain\Notes\Marks\ReadNoteMark;
use Domain\Notes\Mcp\Tools\ReadNoteTool;
use Domain\Notes\Models\Note;
use Override;

/**
 * Writes in the chat of the run that a note was read, with the title of the note, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNoteRead implements Job
{
    use MarksRecord;

    /**
     * @param  string  $noteId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $noteId, public Option $origin = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return Note::findById($this->noteId)->map(self::lineOf(...));
    }

    /**
     * The line of the note, under its title.
     */
    private static function lineOf(Note $note): RecordLine
    {
        return self::lineAbout(RecordReference::of($note), $note->title, ReadNoteTool::class, ReadNoteMark::KEY);
    }
}
