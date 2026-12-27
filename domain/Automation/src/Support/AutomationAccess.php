<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\ActsInHome;
use Domain\Automation\Contracts\ChecksActionReach;
use Domain\Automation\Contracts\ChecksAutomationPermission;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Validation\ValidationException;

/**
 * Checks the users and places involved in a definition before it can do any work. A request makes it once, as most of what
 * reads automations needs it and its own services take long to make.
 */
#[Scoped]
final readonly class AutomationAccess
{
    public function __construct(
        private ActorResolver $actors,
        private AgentsApi $agents,
        private AgentActorType $agentActors,
        private UserActorType $users,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private Journal $journal,
        private CurrentInbox $currentInbox,
        private CheckRunnerRegistry $checks,
    ) {}

    /**
     * Checks that the editor can use the reach, and for an agent also the user who has to approve it.
     */
    public function assertMaySet(Actor $editor, Reach $reach): void
    {
        if (! $reach->leavesHome()) {
            return;
        }

        $isAllowed = array_all(
            $this->editorWithApprovers($editor),
            $reach->isAllowedFor(?, $this->places),
        );

        if ($isAllowed) {
            return;
        }

        if ($this->agentActors->includes($editor)) {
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
            foreach ($this->editorWithApprovers($editor) as $actor) {
                if (! $this->checks->allows($actor, $check)) {
                    throw ValidationException::withMessages([
                        'trigger.target' => __('automation.check.refused.target'),
                    ]);
                }
            }
        }
    }

    /**
     * Whether the actor is an agent, whose user answers for what it sets up.
     */
    public function isAgent(Actor $actor): bool
    {
        return $this->agentActors->includes($actor);
    }

    /**
     * Whether an agent made the draft or changed it, so that its user answers for it.
     */
    public function isDraftOfAgent(AutomationDraft $draft): bool
    {
        return $draft->agent_actor_id->isDefined() || $this->agentActors->includesId($draft->actor_id);
    }

    /**
     * Whether the actor may see the draft: who may read in its home, and the agent that made it there for its user.
     */
    public function mayReadDraft(Actor $actor, AutomationDraft $draft): bool
    {
        return $this->places->mayRead($actor, $draft->homeReference()) || $this->mayChangeDraft($actor, $draft);
    }

    /**
     * Whether the actor may change the draft: who may write in its home, and the agent that made it there for its user.
     */
    public function mayChangeDraft(Actor $actor, AutomationDraft $draft): bool
    {
        $home = $draft->homeReference();

        return $this->places->mayWrite($actor, $home) || (
            $draft->set_from->isDefined()
            && $draft->actor_id === $actor->actorId()
            && $this->mayWriteThroughUser($actor, $home)
        );
    }

    /**
     * Whether the actor may see every chat and folder the definition names besides its home.
     */
    public function mayReadDefinition(Actor $actor, DraftDefinition $definition): bool
    {
        $trigger = $definition->trigger();
        $sourceId = Option::fromArraysValue($trigger, 'source');
        $chatIds = [...$this->actions->chatReachedByDraft($definition), ...$sourceId];
        $chats = array_map(RecordReference::to(Inbox::class, ?), $chatIds);
        $target = Option::fromArraysValue($trigger, 'target')->flatMap(RecordReference::findInText(...));

        return $this->places->mayReadAll($actor, $chats)
            && $target->filterNot($this->checks->allowsTarget($actor, ?))->isEmpty();
    }

    /**
     * Whether the actor may see every chat and folder an automation names besides its home.
     */
    public function mayReadReach(Actor $actor, Reach $reach): bool
    {
        return $this->places->mayReadAll($actor, $reach->otherPlaces())
            && $reach->check->filterNot($this->checks->allows($actor, ?))->isEmpty();
    }

    /**
     * Refuses to have a draft work for an agent that did not make it, as the work is done for its maker.
     */
    public function assertMayStartDraft(Actor $actor, AutomationDraft $draft): void
    {
        if ($this->isAgent($actor) && $draft->actor_id !== $actor->actorId()) {
            throw AutomationRefused::draftOfSomeoneElse();
        }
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
     * Ensures an agent creates the rule in the verified inbox of its turn, or in another chat of its user.
     */
    public function assertMayCreate(Actor $actor, RecordReference $home): void
    {
        if (! $this->agentActors->includes($actor)) {
            return;
        }

        $inbox = $this->currentInbox->id()->getOrThrow(AutomationRefused::withoutHome());
        $verified = RecordReference::to(Inbox::class, $inbox);

        if (! $this->places->mayWrite($actor, $verified)) {
            throw AutomationRefused::outsideHome();
        }

        if (! $verified->equals($home)) {
            $this->assertChatOfItsUser($actor, $home);
        }
    }

    /**
     * Refuses a chat the agent's own user cannot write in.
     */
    public function assertChatOfItsUser(Actor $agent, RecordReference $chat): void
    {
        if (! $this->mayWriteThroughUser($agent, $chat)) {
            throw AutomationRefused::notYourUsersChat();
        }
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
        return $this->currentInbox->id()
            ->filter(fn (): bool => $this->agentActors->includes($editor))
            ->map(RecordReference::to(Inbox::class, ?))
            ->filterNot($home->equals(...));
    }

    /**
     * Whether the actor may change the automation and have it work in its home: who may write there, and the agent that
     * set it from another chat for its user who may.
     */
    public function mayWriteInHome(Actor $actor, Automation $automation): bool
    {
        $home = $automation->homeReference();

        if ($this->places->mayWrite($actor, $home)) {
            return true;
        }

        return $automation->isSetFromElsewhere()
            && in_array($actor->actorId(), $this->agentIds($automation), true)
            && $this->mayWriteThroughUser($actor, $home);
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
     * Whether the definition needs a human decision before it may run.
     */
    public function needsDecision(Automation $automation): bool
    {
        if ($this->agentIds($automation) === []) {
            return false;
        }

        $reach = $automation->reach();

        return $automation->isSetFromElsewhere()
            || $reach->leavesHome()
            || $reach->check->isDefined()
            || $automation->services()->allowsChanges()
            || $this->isOutsideHome($automation->action, $automation->actor_id);
    }

    /**
     * Whether the viewer owns the agent and can decline its pending request.
     */
    public function mayDecline(Actor $actor, Automation $automation): bool
    {
        return $automation->awaitsDecision()
            && $this->users->includes($actor)
            && $this->isResponsible($actor, $automation)
            && $this->places->mayWrite($actor, $automation->homeReference());
    }

    /**
     * Whether the responsible human and original actors currently have the necessary access.
     */
    public function mayApprove(Actor $actor, Automation $automation): bool
    {
        return $this->mayDecline($actor, $automation)
            && $automation->reach()->isAllowedFor($actor, $this->places)
            && $this->mayRunCheck($actor, $automation)
            && $this->originalActorsHaveAccess($automation);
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

    /**
     * Whether the original actors and any approver can still do the work.
     */
    public function originalActorsHaveAccess(Automation $automation): bool
    {
        if (! $this->profileAllowsWork($automation)) {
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

            if ($allowed->filter($this->mayRunCheck(?, $automation))->isEmpty()) {
                return false;
            }
        }

        foreach ($automation->approver_actor_id as $id) {
            return $this->isResponsible($this->actors->actorOf($id), $automation);
        }

        return true;
    }

    /**
     * Whether the automation may do its work now: the profile allows it, and those who made, changed and approved it
     * still have access to what lies outside its place, to its check and to what was approved.
     */
    public function allowsWork(Automation $automation): bool
    {
        $reach = $automation->reach();
        $isApproved = $automation->approver_actor_id->isDefined();

        if ($isApproved || $reach->leavesHome() || $reach->check->isDefined()) {
            return $this->originalActorsHaveAccess($automation);
        }

        return $this->profileAllowsWork($automation);
    }

    /**
     * Whether each agent still has the tool permission under which it supplied the definition.
     */
    public function profileAllowsWork(Automation $automation): bool
    {
        $checks = $this->journal->extensions()->implementing(ChecksAutomationPermission::class)->make();

        foreach ($checks as $check) {
            if (! $check->allows($automation->actor_id, 'automations_create')) {
                return false;
            }

            if ($automation->edited_version > 1) {
                foreach ($automation->editor_actor_id as $editor) {
                    if (! $check->allows($editor, 'automations_update')) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Refuses manual work whose caller cannot reach the inputs and destination.
     */
    public function assertMayRun(Actor $caller, Automation $automation): void
    {
        $automation->assertDecisionAllowsWork();

        if ($automation->reach()->leavesHome() && ! $automation->reach()->isAllowedFor($caller, $this->places)) {
            throw AutomationRefused::unavailableReach();
        }
    }

    /**
     * Whether an explicitly requested run still has its caller's access.
     *
     * @param  Option<string>  $caller
     * @param  Automation  $automation
     * @return bool
     */
    public function callerHasAccess(Option $caller, Automation $automation): bool
    {
        $reach = $automation->reach();

        foreach ($caller as $id) {
            if ($reach->leavesHome()) {
                return $this->actors->findActor($id)->filter($reach->isAllowedFor(?, $this->places))->isDefined();
            }
        }

        return true;
    }

    /**
     * Whether the actor can use every place of the definition.
     */
    private function hasAccess(Actor $actor, Automation $automation): bool
    {
        $reach = $automation->reach();

        if ($reach->leavesHome()) {
            return $reach->isAllowedFor($actor, $this->places);
        }

        return $this->mayWriteInHome($actor, $automation);
    }

    /**
     * Whether the user the agent works for may write in the chat.
     */
    private function mayWriteThroughUser(Actor $agent, RecordReference $chat): bool
    {
        return array_any($this->usersOf($agent), $this->places->mayWrite(?, $chat));
    }

    /**
     * The user the agent works for.
     *
     * @param  Actor  $agent
     * @return list<Actor>
     */
    private function usersOf(Actor $agent): array
    {
        $users = [];

        foreach ($this->agents->findMany(AgentFilters::forActors([$agent->actorId()])) as $record) {
            array_push($users, ...$record->ownerActorId->map($this->actors->actorOf(...)));
        }

        return $users;
    }

    /**
     * Who has to be allowed what the editor sets: the editor, and for an agent also the users who approve it.
     *
     * @param  Actor  $editor
     * @return list<Actor>
     */
    private function editorWithApprovers(Actor $editor): array
    {
        if ($this->agentActors->includes($editor)) {
            return [$editor, ...$this->usersOf($editor)];
        }

        return [$editor];
    }

    /**
     * Whether this user owns each agent responsible for the definition.
     */
    private function isResponsible(Actor $actor, Automation $automation): bool
    {
        $ids = $this->agentIds($automation);

        if ($ids === []) {
            return false;
        }

        $filters = AgentFilters::forActors($ids)->undismissed();
        $records = $this->agents->findMany($filters);

        if ($records->count() !== count($ids)) {
            return false;
        }

        foreach ($records as $record) {
            if ($record->ownerActorId->filter(static fn (string $id): bool => $id === $actor->actorId())->isEmpty()) {
                return false;
            }
        }

        return true;
    }

    /**
     * The agents responsible for the definition.
     *
     * @param  Automation  $automation
     * @return list<string>
     */
    private function agentIds(Automation $automation): array
    {
        $makers = array_unique([$automation->actor_id, ...$automation->editor_actor_id]);

        return array_values(array_filter($makers, $this->agentActors->includesId(...)));
    }
}
