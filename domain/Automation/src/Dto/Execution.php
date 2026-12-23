<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;

/**
 * What an action gets to do its work with: the run it is done for, whose id is the same however often the work is tried,
 * and who made the automation, where it stands and the values it was given.
 */
final class Execution extends JournalDto
{
    /**
     * @param  string  $runId
     * @param  string  $title  what the automation is called
     * @param  string  $makerId
     * @param  RecordReference  $place
     * @param  array<string, string>  $input
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $title,
        public readonly string $makerId,
        public readonly RecordReference $place,
        public readonly array $input,
    ) {}

    /**
     * What the automation does in the run.
     */
    public static function ofRun(Automation $automation, AutomationRun $run): self
    {
        return new self(
            $run->id,
            $automation->title,
            $automation->actor_id,
            $automation->placeReference(),
            $automation->action->input,
        );
    }
}
