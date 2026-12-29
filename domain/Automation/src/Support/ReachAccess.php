<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\ValidationException;

/**
 * Decides who may use the places an automation reaches besides its home, and run its check.
 */
#[Scoped]
final readonly class ReachAccess
{
    public function __construct(
        private ActorResolver $actors,
        private AgentUsers $agentUsers,
        private PlaceAccessRegistry $places,
        private CheckRunnerRegistry $checks,
        private ActionRegistry $actions,
    ) {}

    /**
     * Checks that the editor can use the reach, and for an agent also the user who has to approve it.
     */
    public function assertMaySet(Actor $editor, Reach $reach): void
    {
        if (! $reach->leavesHome()) {
            return;
        }

        $actors = $this->agentUsers->editorWithApprovers($editor);

        if ($this->isAllowed($reach, $actors)) {
            return;
        }

        if ($this->agentUsers->isAgent($editor)) {
            throw AutomationRefused::unavailableToAgent();
        }

        throw AutomationRefused::unavailableReach();
    }

    /**
     * Refuses a check whose editor or approving user cannot run its command.
     */
    public function assertMaySetCheck(Actor $editor, TriggerData $trigger): void
    {
        foreach ($trigger->check() as $check) {
            foreach ($this->agentUsers->editorWithApprovers($editor) as $actor) {
                if (! $this->checks->allows($actor, $check)) {
                    throw ValidationException::withMessages([
                        'trigger.target' => __('automation.check.refused.target'),
                    ]);
                }
            }
        }
    }

    /**
     * Whether the actor may see every chat and folder an automation names besides its home.
     */
    public function mayRead(Actor $actor, Reach $reach): bool
    {
        return $this->places->mayReadAll($actor, $reach->otherPlaces())
            && $reach->check->filterNot($this->checks->allows($actor, ?))->isEmpty();
    }

    /**
     * Whether the actor can run any check command named by this automation.
     */
    public function mayRunCheck(Actor $actor, Automation $automation): bool
    {
        foreach ($automation->trigger->check() as $check) {
            return $this->checks->allows($actor, $check);
        }

        return true;
    }

    /**
     * Refuses manual work whose caller cannot reach the inputs and destination.
     */
    public function assertMayRun(Actor $caller, Automation $automation): void
    {
        $automation->assertDecisionAllowsWork();

        $reach = $automation->reach($this->actions);

        if ($reach->leavesHome() && ! $reach->isAllowedFor($caller, $this->places)) {
            throw AutomationRefused::unavailableReach();
        }
    }

    /**
     * Whether an explicitly requested run still has its caller's access.
     *
     * @param  Automation  $automation
     * @param  Option<string>  $caller
     * @return bool
     */
    public function callerHasAccess(Automation $automation, Option $caller): bool
    {
        $reach = $automation->reach($this->actions);

        foreach ($caller as $id) {
            if ($reach->leavesHome()) {
                return $this->actors->findActor($id)->filter($reach->isAllowedFor(?, $this->places))->isDefined();
            }
        }

        return true;
    }

    /**
     * Whether each of the actors may write where the reach starts and use its other places.
     *
     * @param  Reach  $reach
     * @param  list<Actor>  $actors
     * @return bool
     */
    private function isAllowed(Reach $reach, array $actors): bool
    {
        $writers = $this->places->writersAmong($reach->home, $actors);

        return count($writers) === count($actors)
            && array_all($actors, $reach->mayUseOtherPlaces(?, $this->places));
    }
}
