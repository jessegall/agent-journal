<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * How often an agent that dropped out is started again, and after how long each time.
 */
final class RestartRule extends JournalDto
{
    /**
     * @param  list<int>  $pauses  the seconds before each try
     * @param  bool  $mayTakeOtherAccount  whether another account may go on when its own fails
     */
    public function __construct(
        public readonly array $pauses = [10, 60, 300],
        public readonly bool $mayTakeOtherAccount = true,
    ) {}
}
