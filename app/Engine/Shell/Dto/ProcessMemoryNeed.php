<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * Where a command needs memory and the estimate it starts with.
 */
final class ProcessMemoryNeed extends JournalDto
{
    /**
     * @param  int  $estimate
     * @param  Option<string>  $repeatKey
     * @param  Option<string>  $terminalActorId  none for work the journal runs itself
     * @param  bool  $worksInContainer
     */
    public function __construct(
        public readonly int $estimate,
        public readonly Option $repeatKey,
        public readonly Option $terminalActorId,
        public readonly bool $worksInContainer,
    ) {}
}
