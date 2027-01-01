<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * A record the input of a dispatch names, as it is handed to the child agent.
 */
final class DispatchedRecord extends JournalDto
{
    /**
     * @param  RecordReference  $record
     * @param  string  $text  what the child agent reads of it below its work
     * @param  int  $holderRevision  how often its holder will have changed once it is handed over
     */
    public function __construct(
        public readonly RecordReference $record,
        public readonly string $text,
        public readonly int $holderRevision,
    ) {}
}
