<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDecisions;

/**
 * A class that acts on the outside with the note it is handed, which the rule allows.
 */
final readonly class NotePrinter
{
    public function send(Note $note): void
    {
        file_put_contents('php://memory', (string) $note->getKey());
    }
}
