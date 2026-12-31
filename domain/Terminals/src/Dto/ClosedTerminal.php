<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * What decides whether the agent of a chat can go on without its terminal.
 */
final class ClosedTerminal extends JournalDto
{
    /**
     * @param  string  $chatId
     * @param  string  $ownerId
     * @param  string  $driverRunId
     * @param  bool  $hasOwnFlags
     * @param  Option<string>  $machineMark  none while the machine of its terminal is not known
     * @param  bool  $isContinuableByHand
     */
    public function __construct(
        public readonly string $chatId,
        public readonly string $ownerId,
        public readonly string $driverRunId,
        public readonly bool $hasOwnFlags,
        public readonly Option $machineMark,
        public readonly bool $isContinuableByHand,
    ) {}
}
