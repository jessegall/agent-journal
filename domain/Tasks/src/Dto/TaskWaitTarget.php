<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A record a task can wait for, as a screen and an agent name it.
 */
final class TaskWaitTarget extends JournalDto
{
    /**
     * @param  string  $subjectId  the id its events carry
     * @param  string  $line  such as Waits for task 2468
     * @param  string  $overLine  such as Task 2468 is done
     * @param  bool  $isOver  whether there is nothing to wait for any more
     * @param  Option<string>  $address  where the record is shown
     * @param  Option<TaskUserStep>  $userStep  what a user has to do before the wait can end
     * @param  Option<string>  $inboxId  the chat the record stands in, for one that goes with its chat
     */
    public function __construct(
        public readonly string $subjectId,
        public readonly string $line,
        public readonly string $overLine,
        public readonly bool $isOver,
        public readonly Option $address = new None(),
        public readonly Option $userStep = new None(),
        public readonly Option $inboxId = new None(),
    ) {}
}
