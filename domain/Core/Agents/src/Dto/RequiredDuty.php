<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * A required goal with the words for what is to be done about it.
 */
final class RequiredDuty extends JournalDto
{
    /**
     * @param  RequiredGoalItem  $item
     * @param  string  $what  such as answer Ada in Sales
     */
    public function __construct(
        public readonly RequiredGoalItem $item,
        public readonly string $what,
    ) {}
}
