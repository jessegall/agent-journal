<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides who may read, change and start the draft of an automation.
 */
#[Scoped]
final readonly class DraftAccess
{
    public function __construct(
        private AgentUsers $agentUsers,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private CheckRunnerRegistry $checks,
    ) {}

    /**
     * Whether the actor may see the draft: who may read in its home, and the agent that made it there for its user.
     */
    public function mayRead(Actor $actor, AutomationDraft $draft): bool
    {
        return $this->places->mayRead($actor, $draft->homeReference()) || $this->mayChange($actor, $draft);
    }

    /**
     * Whether the actor may change the draft: who may write in its home, and the agent that made it there for its user.
     */
    public function mayChange(Actor $actor, AutomationDraft $draft): bool
    {
        $home = $draft->homeReference();

        return $this->places->mayWrite($actor, $home) || (
            $draft->set_from->isDefined()
            && $draft->actor_id === $actor->actorId()
            && $this->agentUsers->mayWriteThroughUser($actor, $home)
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
     * Refuses to have a draft work for an agent that did not make it, as the work is done for its maker.
     */
    public function assertMayStart(Actor $actor, AutomationDraft $draft): void
    {
        if ($this->agentUsers->isAgent($actor) && $draft->actor_id !== $actor->actorId()) {
            throw AutomationRefused::draftOfSomeoneElse();
        }
    }
}
