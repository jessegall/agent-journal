<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandResultTypes\Commands\Find;

/**
 * Finds a note, answering null when there is none: refused, it should answer an Option.
 */
final readonly class FindNoteHandler
{
    public function handle(FindNoteCommand $command): string|null
    {
        return $command->id === '' ? null : $command->id;
    }
}
