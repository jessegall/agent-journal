<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Dto\ChatNotice;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a chat says above its messages, from every domain that has something to say there.
 */
#[Scoped]
final readonly class ChatNoticeReader
{
    public function __construct(private Journal $journal) {}

    /**
     * What the chat with the agent says: the first notice the user can act on, else the first one that is only for
     * information; none when there is nothing to do.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return Option<ChatNotice>
     */
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        $told = new None();

        foreach ($this->sources() as $source) {
            foreach ($source->noticeOf($inboxId, $agentActorId) as $notice) {
                if ($notice->canBeSolved()) {
                    return new Some($notice);
                }

                $told = $told->orElse(new Some($notice));
            }
        }

        return $told;
    }

    /**
     * Those of the chats whose notice waits for the user.
     *
     * @param  array<string, list<string>>  $members  the actors in each of the chats, by its id
     * @return list<string>
     */
    public function waitingAmong(array $members): array
    {
        $waitingIds = [];

        foreach ($this->sources() as $source) {
            array_push($waitingIds, ...$source->waitingAmong($members));
        }

        return $waitingIds;
    }

    /**
     * The broadcasts after which the notice of one of the chats is another.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    public function reloadEventsOf(array $inboxIds): array
    {
        $events = [];

        foreach ($this->sources() as $source) {
            array_push($events, ...$source->reloadEventsOf($inboxIds));
        }

        return $events;
    }

    /**
     * Those who have something to say above a chat.
     *
     * @return list<ChatNoticeSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(ChatNoticeSource::class)->make();
    }
}
