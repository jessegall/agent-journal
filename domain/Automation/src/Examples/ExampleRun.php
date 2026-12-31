<?php

declare(strict_types=1);

namespace Domain\Automation\Examples;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Examples\ExampleId;
use Carbon\CarbonImmutable;
use Domain\Automation\Data\AutomationRunItemData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;

/**
 * One time a made-up automation ran.
 */
final class ExampleRun extends JournalDto
{
    /**
     * @param  CarbonImmutable  $at
     * @param  RunCause  $cause
     * @param  RunStatus  $status
     * @param  Option<string>  $reason  why it failed
     */
    public function __construct(
        public readonly CarbonImmutable $at,
        public readonly RunCause $cause,
        public readonly RunStatus $status = RunStatus::Succeeded,
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The run as the history shows it.
     *
     * @param  string  $doneLabel  the words of the action once it is done
     * @return AutomationRunItemData
     */
    public function toItem(string $doneLabel): AutomationRunItemData
    {
        $hasSucceeded = $this->status->is(RunStatus::Succeeded);

        return AutomationRunItemData::from([
            'id' => ExampleId::of("run-{$this->at->getTimestamp()}"),
            'at' => $this->at->toIso8601ZuluString(),
            'cause' => $this->cause->label(),
            'outcome' => $hasSucceeded ? $doneLabel : $this->status->label(),
            'hasFailed' => $this->status->is(RunStatus::Failed),
            'hasSucceeded' => $hasSucceeded,
            'reason' => $this->reason,
        ]);
    }
}
