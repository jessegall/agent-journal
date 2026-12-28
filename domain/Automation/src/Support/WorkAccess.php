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

        $ids = array_unique([
            $automation->actor_id,
            ...$automation->editor_actor_id,
            ...$automation->approver_actor_id,
        ]);

        $action = $this->actions->available($automation->action->key);

        foreach ($action as $provider) {
            if ($provider->describe()->namesRecipient) {
                $ids[] = $automation->action->recipientId;
            }
        }

        foreach ($ids as $id) {
            $allowed = $this->actors->findActor($id)->filter($this->hasAccess(?, $automation));

            if ($allowed->filter($this->reach->mayRunCheck(?, $automation))->isEmpty()) {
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

        return true;
    }

    /**
     * Whether the actor can use every place of the definition.
     */
    private function hasAccess(Actor $actor, Automation $automation): bool
    {
        $reach = $automation->reach($this->actions);

        if ($reach->leavesHome()) {
            return $reach->isAllowedFor($actor, $this->places);
        }

        return $this->home->mayWrite($actor, $automation);
    }
}
