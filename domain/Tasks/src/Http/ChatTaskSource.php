<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\PageMemory;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\Events\LinkEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Closure;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatRecordSource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The tasks of a chat: those in focus of its agents, and those linked to it, such as the ones its messages name.
 */
#[ForRecord(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatTaskSource implements ChatRecordSource
{
    public function __construct(private LinkReader $links, private ChatFocusReader $focus, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        $linked = $this->linkedIdsIn($inboxId);
        $focus = array_keys($this->focus->focusIn($inboxId));
        $ids = array_unique([...$focus, ...$linked, ...$dockedIds()]);

        return array_slice(array_values($ids), 0, self::LIMIT);
    }

    /**
     * The newest tasks linked to the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function linkedIdsIn(string $inboxId): array
    {
        $chat = RecordReference::to(Inbox::class, $inboxId);

        return $this->page->remember(
            self::class.'.links.'.$inboxId,
            fn (): array => $this->links->newestIdsLinkedTo($chat, Task::class, self::LIMIT),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function arrivalEventsIn(string $inboxId): array
    {
        return DataResolver::broadcastNamesAt([LinkEvent::class], [RecordReference::to(Inbox::class, $inboxId)]);
    }
}
