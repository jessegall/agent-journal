<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessorUse;

/**
 * What the journal sees of a running background process that helps to tell whether it still does its work.
 */
final class ProcessSigns extends JournalDto
{
    /**
     * @param  int  $minutesRunning
     * @param  bool  $isOutputKnown  whether the journal sees what it prints, which it does not for a moved command
     * @param  Option<int>  $minutesSilent  since it last printed something; none when it printed nothing
     * @param  ProcessorUse  $processorUse
     */
    public function __construct(
        public readonly int $minutesRunning,
        public readonly bool $isOutputKnown,
        public readonly Option $minutesSilent,
        public readonly ProcessorUse $processorUse,
    ) {}
}
