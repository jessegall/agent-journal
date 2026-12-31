<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatTabStandingShown;
use Domain\Chat\Data\ChatTabStandingData;
use Domain\Chat\Dto\ChatMembers;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the users in a chat how it stands, once its agent starts or ends a turn.
 */
#[DisplayOnly]
final readonly class ShowChatTabStanding implements NewestDisplay
{
    public function __construct(
        private ChatMemberCache $members,
        private ChatTabReader $tabs,
        private Dispatcher $events,
        private PageMemory $page,
    ) {}

    /**
     * Sends them what the tab of the chat shows; nothing for a chat only agents are in.
     */
    public function handle(DriverRunStateEvent $event): void
    {
        foreach (self::shownBy($event) as $inboxId) {
            $members = $this->membersFor($event, $inboxId);

            if ($members->users === []) {
                return;
            }

            $agentActorIds = array_values(array_diff($members->actors, $members->users));

            // Its parts name the same agents, so they are read once for all of them.
            $standing = $this->page->shared(
                fn (): ChatTabStandingData => $this->tabs->standingOf($inboxId, $agentActorIds),
            );

            $this->events->dispatch(new ChatTabStandingShown($members->users, $inboxId, $standing));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof DriverRunStateEvent || ($event instanceof HookCalled && ! $event->changesTurn)) {
            return new None();
        }

        return InboxSubject::inboxIdOf($event->subject);
    }

    /**
     * The members of the chat the event is about.
     *
     * @param  DriverRunStateEvent  $event
     * @param  string  $inboxId
     * @return ChatMembers
     */
    private function membersFor(DriverRunStateEvent $event, string $inboxId): ChatMembers
    {
        if ($event instanceof DriverRunEnded) {
            return $this->members->currentMembersOf($inboxId);
        }

        return $this->members->membersOf($inboxId);
    }
}
