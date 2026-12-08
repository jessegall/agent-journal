<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerReads;

/**
 * A class a handler uses that reads a note for it, which the rule refuses: the handler reads through its resolver.
 */
final readonly class NoteTitleQuery
{
    public function titleOf(string $noteId): string
    {
        return (string) NoteResolver::one($noteId)->resolve()->getAttribute('title');
    }
}
