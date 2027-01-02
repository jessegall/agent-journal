<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\PageMemory;
use App\Engine\Domains\QueryLimit;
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
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The tasks of a chat: those its agents hold, and those linked to it, such as the ones its messages name. Every
 * unfinished one is listed, and of the ended ones those linked last.
 */
#[ForRecord(Task::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatTaskSource implements ChatRecordSource
{
    /**
     * How many unfinished tasks a chat lists at most.
     */
    private const int UNFINISHED_LIMIT = 400;

    public function __construct(private LinkReader $links, private ChatFocusReader $focus, private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array
    {
        $focus = array_keys($this->focus->focusIn($inboxId));
        $ids = array_unique([...$focus, ...$this->ownIdsIn($inboxId), ...$dockedIds()]);

        return array_slice(array_values($ids), 0, QueryLimit::RECORD_LIMIT);
    }

    /**
     * The unfinished tasks of the chat, and then the newest linked to it, whether they ended or not.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function ownIdsIn(string $inboxId): array
    {
        return [...$this->unfinishedIdsIn($inboxId), ...$this->linkedIdsIn($inboxId)];
    }

    /**
     * The unfinished tasks the agents of the chat hold or that are linked to it, the newest first.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function unfinishedIdsIn(string $inboxId): array
    {
        return $this->page->remember(
            self::class.'.unfinished.'.$inboxId,
            fn (): array => $this->readUnfinishedIdsIn($inboxId),
        );
    }

    /**
     * Those tasks, read from the store.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function readUnfinishedIdsIn(string $inboxId): array
    {
        $chat = RecordReference::to(Inbox::class, $inboxId);
        $agentIds = $this->focus->agentIdsIn($inboxId);

        return Task::query()
            ->notEnded()
            ->where(fn (Builder $tasks): Builder => $tasks
                ->whereIn('holder_actor_id', $agentIds)
                ->orWhere(fn (Builder $linked) => $this->links->keepLinkedTo($linked, $chat)))
            ->newestNumberFirst()
            ->limit(self::UNFINISHED_LIMIT)
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * The newest tasks linked to the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function linkedIdsIn(string $inboxId): array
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
