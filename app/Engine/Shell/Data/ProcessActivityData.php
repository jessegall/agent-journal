<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Shell\Enums\ProcessorUse;

/**
 * What a running background process does: how long it runs, when it last printed and if it uses the processor.
 */
final class ProcessActivityData extends JournalData
{
    /**
     * @param  int  $minutesRunning
     * @param  bool  $isOutputKnown  whether the journal reads what it prints, which it does not for a moved command
     * @param  ProcessorUse  $processorUse
     * @param  Option<int>  $minutesSilent  since it last printed something; none when it printed nothing
     */
    public function __construct(
        public readonly int $minutesRunning,
        public readonly bool $isOutputKnown,
        public readonly ProcessorUse $processorUse,
        public readonly Option $minutesSilent,
    ) {}

    /**
     * Whether the process uses the processor, or printed something within the minutes.
     */
    public function isActiveWithin(int $minutes): bool
    {
        $hasPrinted = $this->minutesSilent
            ->filter(static fn (int $silent): bool => $silent < $minutes)
            ->isDefined();

        return $hasPrinted || $this->processorUse->is(ProcessorUse::Working);
    }
}
