<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use Domain\Automation\Contracts\ChecksAutomationPermission;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides whether an automation may still do its work, for everybody who made, changed and approved it.
 */
#[Scoped]
final readonly class WorkAccess
{
    public function __construct(
        private ActorResolver $actors,
        private AgentUsers $agentUsers,
        private ActionRegistry $actions,
        private Journal $journal,
        private PlaceAccessRegistry $places,
        private HomeAccess $home,
        private ReachAccess $reach,
    ) {}

    /**
     * Whether the automation may do its work now: the profile allows it, and those who made, changed and approved it
     * still have access to what lies outside its place, to its check and to what was approved.
     */
    public function allows(Automation $automation): bool
    {
        $reach = $automation->reach($this->actions);
        $isApproved = $automation->approver_actor_id->isDefined();

        if ($isApproved || $reach->leavesHome() || $reach->check->isDefined()) {
            return $this->originalActorsHaveAccess($automation);
        }

        return $this->profileAllows($automation);
    }

    /**
     * Whether the original actors and any approver can still do the work.
     */
    public function originalActorsHaveAccess(Automation $automation): bool
    {
        if (! $this->profileAllows($automation)) {
            return false;
        }

        $ids = [$automation->actor_id, ...$automation->editor_actor_id, ...$automation->approver_actor_id];

        $action = $this->actions->available($automation->action->key);

        foreach ($action as $provider) {
            if ($provider->describe()->namesRecipient) {
                $ids[] = $automation->action->recipientId;
            }
        }

        $actors = [];

        foreach (array_unique($ids) as $id) {
            $actor = $this->actors->findActor($id);

            if ($actor->isEmpty()) {
                return false;
            }

            $actors[] = $actor->get();
        }

        $reach = $automation->reach($this->actions);
        $writers = $this->places->writersAmong($reach->home, $actors);

        foreach ($actors as $actor) {
            if (! $this->hasAccess($actor, $automation, $reach, $writers)
                || ! $this->reach->mayRunCheck($actor, $automation)) {
                return false;
            }
        }

        foreach ($automation->approver_actor_id as $id) {
            return $this->agentUsers->isResponsible($this->actors->actorOf($id), $automation);
        }

        return true;
    }

    /**
     * Whether each agent still has the tool permission under which it supplied the definition.
     */
    public function profileAllows(Automation $automation): bool
    {
        $checks = $this->journal->extensions()->implementing(ChecksAutomationPermission::class)->make();

        foreach ($checks as $check) {
            if (! $check->allows($automation->actor_id, CreateAutomationTool::NAME)) {
                return false;
            }

            if ($automation->edited_version > 1) {
                foreach ($automation->editor_actor_id as $editor) {
                    if (! $check->allows($editor, UpdateAutomationTool::NAME)) {
                        return false;
                    }
                }
            }
        }

        return $this->shellAllows($automation, $checks);
    }

    /**
     * Whether the shell rules of the agent that gave the command of the check still allow it; a user's own command is
     * not judged.
     *
     * @param  Automation  $automation
     * @param  list<ChecksAutomationPermission>  $rules
     * @return bool
     */
    private function shellAllows(Automation $automation, array $rules): bool
    {
        $makerId = $automation->editor_actor_id->getOrElse($automation->actor_id);

        if (! $this->agentUsers->isAgent($this->actors->actorOf($makerId))) {
            return true;
        }

        foreach ($automation->trigger->check() as $check) {
            foreach ($rules as $rule) {
                if ($rule->refusalOfCommand($makerId, $check->command)->isDefined()) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Whether the actor can use every place of the definition.
     *
     * @param  Actor  $actor
     * @param  Automation  $automation
     * @param  Reach  $reach
     * @param  list<string>  $writers
     * @return bool
     */
    private function hasAccess(Actor $actor, Automation $automation, Reach $reach, array $writers): bool
    {
        $mayWrite = in_array($actor->actorId(), $writers, true);

        if ($reach->leavesHome()) {
            return $mayWrite && $reach->mayUseOtherPlaces($actor, $this->places);
        }

        return $mayWrite || $this->home->mayWriteThroughUser($actor, $automation, $writers);
    }
}
