<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Exceptions\AutomationRefused;

/**
 * Does the work of a run through its action.
 */
final readonly class RunWorker
{
    public function __construct(private ActionRegistry $actions, private PlaceAccessRegistry $places) {}

    /**
     * What the action did for the maker; refused while the domain of the action is off, and when the maker may no
     * longer write where the automation stands.
     */
    public function work(Actor $maker, Execution $execution): OutcomeData
    {
        $action = $this->actions->actionOf($execution->action->key);

        if (! $this->places->mayWrite($maker, $execution->place)) {
            throw AutomationRefused::makerMayNotWrite($maker->name());
        }

        return $action->perform($execution);
    }
}
