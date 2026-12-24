<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A task as a file with findings shows it: its number, who has it, and its page.
 */
final readonly class FindingTaskMark
{
    /**
     * @param  int  $number
     * @param  Option<string>  $holder
     * @param  Option<string>  $href
     */
    public function __construct(
        public int $number,
        public Option $holder = new None(),
        public Option $href = new None(),
    ) {}
}
