<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Automation;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;

/**
 * Decides who may set up something in a home, and have it work there.
 */
#[Scoped]
final readonly class HomeAccess
{
    public function __construct(
        private AgentUsers $agentUsers,
        private PlaceAccessRegistry $places,
        private CurrentInbox $currentInbox,
    ) {}

    /**
     * Ensures an agent creates the rule in the verified inbox of its turn, or in another chat of its user.
     */
    public function assertMayCreate(Actor $actor, RecordReference $home): void
    {
        if (! $this->agentUsers->isAgent($actor)) {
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
        if (! $this->agentUsers->mayWriteThroughUser($agent, $chat)) {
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
            ->filter(fn (): bool => $this->agentUsers->isAgent($editor))
            ->map(RecordReference::to(Inbox::class, ?))
            ->filterNot($home->equals(...));
    }

    /**
     * Whether the actor may change the automation and have it work in its home: who may write there, and the agent that
     * set it from another chat for its user who may.
     */
    public function mayWrite(Actor $actor, Automation $automation): bool
    {
        $home = $automation->homeReference();

        if ($this->mayInheritAccess($actor, $automation)) {
            $actors = [$actor, ...$this->agentUsers->usersOf($actor)];

            return $this->places->writersAmong($home, $actors) !== [];
        }

        return $this->places->mayWrite($actor, $home);
    }

    /**
     * Whether an agent that made the automation from another chat may write through its own user.
     *
     * @param  Actor  $actor
     * @param  Automation  $automation
     * @param  list<string>  $knownWriters  actors verified in the same access check
     * @return bool
     */
    public function mayWriteThroughUser(Actor $actor, Automation $automation, array $knownWriters = []): bool
    {
        return $this->mayInheritAccess($actor, $automation)
            && $this->agentUsers->mayWriteThroughUser($actor, $automation->homeReference(), $knownWriters);
    }

    /**
     * Whether the actor set the definition up as an agent working from another chat.
     */
    private function mayInheritAccess(Actor $actor, Automation $automation): bool
    {
        return $automation->isSetFromElsewhere()
            && in_array($actor->actorId(), $this->agentUsers->agentIdsOf($automation), true);
    }
}
