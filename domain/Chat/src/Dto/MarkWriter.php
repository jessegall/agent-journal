<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Who writes a chat mark: whether they are a member of its chat, and the chat their run works in when they write from
 * a run.
 */
final class MarkWriter extends JournalDto
{
    /**
     * @param  Option<string>  $runSubject  the subject of the writer's run; none outside a run
     */
    public function __construct(
        public readonly Option $runSubject,
    ) {}
}
