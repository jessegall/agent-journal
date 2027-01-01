<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Goals\Priority;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * The goal of one kind an agent is at.
 */
final class GoalCurrent extends JournalDto
{
    /**
     * @param  RecordReference  $record
     * @param  int  $priority  the priority that counts
     * @param  Option<string>  $name  how a short line names it; none when the viewer may not see it
     */
    public function __construct(
        public readonly RecordReference $record,
        public readonly int $priority,
        public readonly Option $name,
    ) {}

    /**
     * Whether it is at this one before the other.
     */
    public function comesBefore(self $other): bool
    {
        return Priority::rankOf($this->priority, $this->record) < Priority::rankOf($other->priority, $other->record);
    }
}
