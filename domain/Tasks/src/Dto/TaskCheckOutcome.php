<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What one run of a task's check command found.
 */
final class TaskCheckOutcome extends JournalDto
{
    /**
     * @param  bool  $isPassing
     * @param  Option<string>  $problem  why the command could not run; none when it ran
     */
    public function __construct(
        public readonly bool $isPassing,
        public readonly Option $problem = new None(),
    ) {}
}
