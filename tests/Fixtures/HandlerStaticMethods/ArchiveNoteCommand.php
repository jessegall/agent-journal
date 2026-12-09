<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStaticMethods;

/**
 * Archives the notes it names.
 */
final readonly class ArchiveNoteCommand
{
    /**
     * @param  list<string>  $noteIds
     */
    public function __construct(public array $noteIds, public string $archiveId) {}
}
