<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Contracts\ChecksActionReach;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides whether an automation waits for a user, and who that is.
 */
#[Scoped]
final readonly class ApprovalAccess
{
    public function __construct(
        private AgentUsers $agentUsers,
        private UserActorType $users,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private ReachAccess $reach,
        private WorkAccess $work,
    ) {}

    /**
     * Whether the definition needs a human decision before it may run.
     */
    public function needsDecision(Automation $automation): bool
    {
        if ($this->agentUsers->agentIdsOf($automation) === []) {
            return false;
        }

        $reach = $automation->reach($this->actions);

        return $automation->isSetFromElsewhere()
            || $reach->leavesHome()
            || $reach->check->isDefined()
            || $automation->services()->allowsChanges()
            || $this->isOutsideHome($automation->action, $automation->actor_id);
    }

    /**
     * Whether the action extends beyond what its provider declares local.
     */
    public function isOutsideHome(ActionData $action, string $makerId): bool
    {
        $provider = $this->actions->actionOf($action->key);

        if ($provider instanceof ChecksActionReach) {
            return $provider->leavesHome($action, $makerId);
        }

        return ! $provider instanceof ActsInHome;
    }

    /**
     * Whether the viewer owns the agent and can refuse its pending request.
     */
    public function mayDecline(Actor $actor, Automation $automation): bool
    {
        return $automation->awaitsDecision()
            && $this->users->includes($actor)
            && $this->agentUsers->isResponsible($actor, $automation)
            && $this->places->mayWrite($actor, $automation->homeReference());
    }

    /**
     * Whether the responsible human and original actors currently have the necessary access.
     */
    public function mayApprove(Actor $actor, Automation $automation): bool
    {
        return $this->mayDecline($actor, $automation)
            && $automation->reach($this->actions)->isAllowedFor($actor, $this->places)
            && $this->reach->mayRunCheck($actor, $automation)
            && $this->work->originalActorsHaveAccess($automation);
    }

    /**
     * Whether the responsible user can give the requested answer.
     */
    public function mayDecide(Actor $actor, Automation $automation, bool $approved): bool
    {
        if ($approved) {
            return $this->mayApprove($actor, $automation);
        }

        return $this->mayDecline($actor, $automation);
    }
}
