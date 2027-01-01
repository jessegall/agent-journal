<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

/**
 * Says what changed for the viewer in a chat because a guest reads along.
 */
interface GuestNoticeSource
{
    /**
     * The lines to show beside the guests of the chat; none while nothing changed.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function noticesFor(string $inboxId): array;
}
