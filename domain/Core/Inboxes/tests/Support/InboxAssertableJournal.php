<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\Events\MessageCreated;
use Tests\Support\Journal\AssertableJournal;

/**
 * What a journal can be asserted on for inboxes.
 */
final class InboxAssertableJournal extends AssertableJournal
{
    /**
     * Asserts a message was written in the inbox, or exactly this many.
     *
     * @param  string  $inboxId
     * @param  int  $times  at least one when left out
     * @return self
     */
    public function assertMessageWasSent(string $inboxId, int $times = self::AT_LEAST_ONCE): self
    {
        $inInbox = static fn (MessageCreated $event): bool => $event->inboxId === $inboxId;

        return $this->assertRaised(MessageCreated::class, $inInbox, $times);
    }
}
