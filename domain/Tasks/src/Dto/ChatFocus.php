<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A task an agent of a chat has in focus, as its row shows it.
 */
final class ChatFocus extends JournalDto
{
    /**
     * @param  Option<string>  $since  when the task was started; none for one started before the journal kept it
     * @param  bool  $isWorking  whether a turn of its agent runs
     */
    public function __construct(
        public readonly Option $since,
        public readonly bool $isWorking,
    ) {}
}
