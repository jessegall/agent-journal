<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides what an editor may set up in an automation or a draft, and whether a user has to approve it first.
 */
#[Scoped]
final readonly class EditorAccess
{
    public function __construct(
        private AgentUsers $agentUsers,
        private HomeAccess $home,
        private ReachAccess $reach,
        private ApprovalAccess $approval,
        private ActionRegistry $actions,
    ) {}

    /**
     * Whether the actor is an agent, whose user answers for what it sets up.
     */
    public function isAgent(Actor $actor): bool
    {
        return $this->agentUsers->isAgent($actor);
    }

    /**
     * Ensures an agent creates the rule in the verified inbox of its turn, or in another chat of its user.
     */
    public function assertMayCreate(Actor $actor, RecordReference $home): void
    {
        $this->home->assertMayCreate($actor, $home);
    }

    /**
     * The chat the agent works in while it sets something in another one; none for a user, or in the home itself.
     *
     * @param  Actor  $editor
     * @param  RecordReference  $home
     * @return Option<RecordReference>
     */
    public function otherChatOf(Actor $editor, RecordReference $home): Option
    {
        return $this->home->otherChatOf($editor, $home);
    }

    /**
     * Gives the reach the editor and its approver are allowed to set.
     */
    public function reachToSet(Actor $editor, TriggerData $trigger, ActionData $action, RecordReference $home): Reach
    {
        $destination = $this->actions->chatReachedBy($action->key, $action->input);
        $reach = Reach::of($trigger, $home, $destination);

        $this->reach->assertMaySet($editor, $reach);

        return $reach;
    }

    /**
     * Whether the definition needs a human decision before it may run.
     */
    public function needsDecision(Automation $automation): bool
    {
        return $this->approval->needsDecision($automation);
    }

    /**
     * Whether the responsible human and original actors currently have the necessary access.
     */
    public function mayApprove(Actor $actor, Automation $automation): bool
    {
        return $this->approval->mayApprove($actor, $automation);
    }
}
