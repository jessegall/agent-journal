<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Chat\Broadcasts\AgentMessageStateShown;
use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends what the agents in an inbox do now to everyone in the chats with a box of what they write to each other.
 */
final readonly class ShowAgentMessageState
{
    public function __construct(
        private AgentMessageStateReader $states,
        private ChatMemberCache $members,
        private Dispatcher $events,
    ) {}

    /**
     * Reads the state once; nothing for a run no chat has a box of.
     */
    public function handle(DriverRunShownEvent $event): void
    {
        if ($event instanceof ChoosesItsGroups && ! $event->isInGroup(DriverRunShownEvent::class)) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $viewerIds = $this->viewersOf($inboxId);

            if ($viewerIds !== []) {
                $this->events->dispatch(new AgentMessageStateShown($viewerIds, $inboxId, $this->states->stateOf($inboxId)));
            }
        }
    }

    /**
     * Who is in the chats with a box of the inbox, each once.
     *
     * @param  string  $boxedInboxId
     * @return list<string>
     */
    private function viewersOf(string $boxedInboxId): array
    {
        $viewerIds = [];

        $boxes = ChatMark::query()->messageBoxesOf($boxedInboxId)->standingInChat();

        foreach ($boxes->distinct()->pluck('inbox_id') as $chatId) {
            array_push($viewerIds, ...$this->members->idsOf($chatId));
        }

        return array_values(array_unique($viewerIds));
    }
}
