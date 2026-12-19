<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Which lines of a task's log a page shows: the newest ones, up to a number, or only the important ones among them.
 */
final class TaskLogView extends JournalDto
{
    /**
     * How many more lines a page shows with each press of the button below the log.
     */
    public const int LINES_PER_STEP = 50;

    public function __construct(
        public readonly int $lineCount,
        public readonly bool $isImportantOnly,
    ) {}

    /**
     * How many lines to show with the older ones; none when the page shows fewer than it may, as the log
     * has no more then.
     *
     * @param  int  $shownCount
     * @return Option<int>
     */
    public function nextLineCount(int $shownCount): Option
    {
        return Option::when($shownCount === $this->lineCount, $this->lineCount + self::LINES_PER_STEP);
    }
}
