<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatConnectionSource;
use Domain\Chat\Data\ChatConnectionData;

/**
 * Asks the domains that share chats with other places about one chat.
 */
final readonly class ChatConnections
{
    public function __construct(private Journal $journal) {}

    /**
     * The other place the chat is shared with; none for a chat that stands only here.
     *
     * @param  string  $inboxId
     * @return Option<ChatConnectionData>
     */
    public function connectionOf(string $inboxId): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->connectionOf($inboxId) as $connection) {
                return new Some($connection);
            }
        }

        return new None();
    }

    /**
     * The event groups after which the connection of the chat is read again.
     *
     * @param  string  $inboxId
     * @return list<class-string>
     */
    public function eventsOf(string $inboxId): array
    {
        $events = [];

        foreach ($this->sources() as $source) {
            array_push($events, ...$source->eventsOf($inboxId));
        }

        return $events;
    }

    /**
     * What the domains that are switched on give.
     *
     * @return iterable<ChatConnectionSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(ChatConnectionSource::class)->make();
    }
}
