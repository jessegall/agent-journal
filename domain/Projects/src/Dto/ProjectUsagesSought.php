<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The place of a name whose usages are asked.
 */
final class ProjectUsagesSought extends JournalDto
{
    /**
     * @param  string  $file
     * @param  int  $line  counted from one
     * @param  int  $column  counted as a browser counts, from zero
     * @param  int  $choice  which of the meanings is asked
     * @param  Option<string>  $cursor
     */
    public function __construct(
        public readonly string $file,
        public readonly int $line,
        public readonly int $column,
        public readonly int $choice = 0,
        public readonly Option $cursor = new None(),
    ) {}
}
