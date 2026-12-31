<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Code\Contracts\SharedChats;
use Domain\Code\Exceptions\CodeRefused;

/**
 * Reads which chats are shared with another journal, to which no lines of code are sent.
 */
final readonly class SharedChatReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The ids of the shared chats.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(SharedChats::class)->make() as $shared) {
            $ids = [...$ids, ...$shared->ids()];
        }

        return $ids;
    }

    /**
     * Refuses the chat when it is shared with another journal.
     */
    public function refuseShared(string $inboxId): void
    {
        if (in_array($inboxId, $this->ids(), true)) {
            throw CodeRefused::sharedChat();
        }
    }
}
