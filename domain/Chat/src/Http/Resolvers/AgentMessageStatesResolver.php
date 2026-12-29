<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Entries\AgentMessageStateReader;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Reads what the agents do that the agent of the chat wrote with last.
 *
 * @implements PageResolver<list<AgentMessageStateData>>
 */
final class AgentMessageStatesResolver implements PageResolver
{
    /**
     * How many of the last boxes in the chat say what their agents do.
     */
    private const int BOXES_READ = 20;

    /**
     * @var list<string>
     */
    private array $inboxIds;

    public function __construct(
        private readonly ConversationChat $chat,
        private readonly AgentMessageStateReader $states,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AgentMessageStateData>
     */
    #[Override]
    public function resolve(): array
    {
        return $this->states->statesOf($this->inboxIds());
    }

    /**
     * The run and message events of the inboxes shown in the recent boxes.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $place = $this->chat->place();
        $events = [DataResolver::broadcastNameAt(ChatEvent::class, $place)];

        foreach ($this->inboxIds() as $inboxId) {
            $place = RecordReference::to(Inbox::class, $inboxId);

            $events[] = DataResolver::broadcastNameAt(MessageEvent::class, $place);
            $events[] = DataResolver::broadcastNameAt(DriverRunShownEvent::class, $place);
        }

        return array_values(array_unique($events));
    }

    /**
     * The inboxes of the recent boxes, each once.
     *
     * @return list<string>
     */
    private function inboxIds(): array
    {
        return $this->inboxIds ??= ChatMark::query()
            ->inInbox($this->chat->recordId())
            ->messageBoxes()
            ->standingInChat()
            ->latest('id')
            ->limit(self::BOXES_READ)
            ->get(['id', 'boxed_inbox_id'])
            ->map(static fn (ChatMark $box): string => $box->boxedInboxId())
            ->unique()
            ->values()
            ->all();
    }
}
