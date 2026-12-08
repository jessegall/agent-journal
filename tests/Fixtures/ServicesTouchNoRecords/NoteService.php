<?php

declare(strict_types=1);

namespace Tests\Fixtures\ServicesTouchNoRecords;

/**
 * A service that reads records through a resolver, which the rule refuses.
 */
final readonly class NoteService
{
    /**
     * @param  NoteResolver<Note>  $note
     */
    public function __construct(private NoteResolver $note) {}

    public function title(): string
    {
        return (string) $this->note->resolve()->getAttribute('title');
    }
}
