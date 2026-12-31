<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Records\Contracts\LinkWriter;
use App\Engine\Records\RecordReference;
use Domain\TestExtension\Models\Note;

/**
 * Links a note to the record it is about.
 */
final readonly class NoteLinks
{
    public function __construct(private LinkWriter $links) {}

    /**
     * Links the note to the record.
     */
    public function about(string $noteId, RecordReference $record): void
    {
        $this->links->link(RecordReference::to(Note::class, $noteId), $record);
    }
}
