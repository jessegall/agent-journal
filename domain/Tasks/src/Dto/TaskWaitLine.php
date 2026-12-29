<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One reason a task waits, in a few words.
 */
final class TaskWaitLine extends JournalDto
{
    /**
     * @param  string  $text
     * @param  Option<string>  $address  where what it waits for is shown
     * @param  Option<string>  $waitId  the wait a user can take away
     * @param  Option<TaskUserStep>  $userStep  what a user has to do with it
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $address = new None(),
        public readonly Option $waitId = new None(),
        public readonly Option $userStep = new None(),
    ) {}
}
