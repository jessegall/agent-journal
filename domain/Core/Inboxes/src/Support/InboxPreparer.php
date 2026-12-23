<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Inboxes\Contracts\MessagePreparation;

/**
 * Lets the other domains make an inbox ready before a message is written in it, whichever way the message comes in. It
 * runs before the command that writes the message, as what stands before it is a message of its own.
 */
final readonly class InboxPreparer
{
    public function __construct(private Journal $journal) {}

    /**
     * Makes the inbox ready for the message the current actor is about to write.
     */
    public function prepare(string $inboxId): void
    {
        foreach ($this->journal->extensions()->implementing(MessagePreparation::class)->make() as $preparation) {
            $preparation->prepare($inboxId);
        }
    }
}
