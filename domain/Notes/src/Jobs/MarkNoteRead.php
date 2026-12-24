<?php

declare(strict_types=1);

namespace Domain\Notes\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Notes\Marks\ReadNoteMark;
use Domain\Notes\Mcp\Tools\ReadNoteTool;
use Domain\Notes\Models\Note;

/**
 * Writes in the chat of the run that a note was read, with the title of the note, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNoteRead implements Job
{
    /**
     * @param  string  $noteId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $noteId, public Option $origin = new None()) {}

    /**
     * Writes the mark, once for a note read more than once in a run; nothing outside a run or for a note that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach (Note::findById($this->noteId) as $note) {
                $chat->mark(
                    $origin,
                    self::class,
                    ReadNoteTool::class,
                    $note->id,
                    ReadNoteMark::KEY,
                    $note->title,
                    openedRecord: new Some(RecordReference::of($note)),
                );
            }
        }
    }
}
