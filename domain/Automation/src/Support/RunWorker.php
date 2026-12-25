<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Contracts\DeferredAction;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;

/**
 * Does the work of a run through its action.
 */
final readonly class RunWorker
{
    /**
     * How long an actor can take a deferred run.
     */
    private const int WAIT_MINUTES = 30;

    public function __construct(
        private ActionRegistry $actions,
        private AutomationAccess $access,
        private CurrentActor $current,
        private DriverRunStore $runs,
    ) {}

    /**
     * What the action did for the maker; refused while the domain of the action is off, and when the maker may no
     * longer write where the automation stands.
     *
     * @param  Actor  $maker
     * @param  Automation  $automation
     * @param  AutomationRun  $run
     * @param  Option<RunOrigin>  $origin
     * @return Option<OutcomeData>|Job the receipt, a request to the actor, or none for an unrelated turn
     */
    public function work(
        Actor $maker,
        Automation $automation,
        AutomationRun $run,
        Option $origin = new None(),
    ): Option|Job {
        $action = $this->actions->actionOf($automation->action->key);
        $execution = Execution::ofRun($automation, $run);

        if (! $this->access->mayWriteInHome($maker, $automation)) {
            throw AutomationRefused::makerMayNotWrite($maker->name());
        }

        if ($action instanceof DeferredAction) {
            if ($run->updated_at?->isBefore(now()->subMinutes(self::WAIT_MINUTES))) {
                throw AutomationRefused::actorDidNotStart();
            }

            return $this->deferredWork($action, $execution, $run, $origin);
        }

        if ($origin->isDefined()) {
            return new None();
        }

        return new Some($action->perform($execution));
    }

    /**
     * Requests the actor's work or completes it in a verified turn in the automation's home.
     *
     * @param  DeferredAction  $action
     * @param  Execution  $execution
     * @param  AutomationRun  $run
     * @param  Option<RunOrigin>  $origin
     * @return Option<OutcomeData>|Job
     */
    private function deferredWork(
        DeferredAction $action,
        Execution $execution,
        AutomationRun $run,
        Option $origin,
    ): Option|Job {
        if ($origin->isEmpty()) {
            return $action->request($execution, $run->version);
        }

        $live = $origin->get();
        $subject = $execution->home->toText();
        $actorId = $action->actorId($execution->action);

        $isSameWork = $live->actorId === $actorId && $live->subject === $subject;

        if (! $isSameWork || ! $this->isActive($live)) {
            return new None();
        }

        $outcome = $this->current->actingAs($actorId, static fn (): OutcomeData => $action->perform($execution));

        return new Some($outcome);
    }

    /**
     * Whether the run of the origin has not ended and nobody requested it to stop, which stays so while it is locked.
     */
    private function isActive(RunOrigin $origin): bool
    {
        $filters = DriverRunFilters::ofOrigin($origin)->open()->unstopped()->locked();

        return $this->runs->findFirst($filters)->isDefined();
    }
}
