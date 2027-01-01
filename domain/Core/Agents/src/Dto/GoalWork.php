<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;

/**
 * What an agent is at now, as a line says it, with the record it is about.
 */
final class GoalWork extends JournalDto
{
    /**
     * @param  string  $doing  such as answering Jo in "Sales"
     * @param  RecordReference  $record  the chat or the record of the work
     */
    public function __construct(
        public readonly string $doing,
        public readonly RecordReference $record,
    ) {}
}
