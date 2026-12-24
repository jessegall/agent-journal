<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Inboxes\Contracts\MessagePreparation;
use Domain\Core\Inboxes\SharedInboxResolver;

/**
 * Lets the other domains make an inbox ready before a message is written in it, whichever way the message comes in. It
 * runs before the command that writes the message, as what stands before it is a message of its own.
 */
final readonly class InboxPreparer
{
    public function __construct(private Journal $journal, private SharedInboxResolver $inboxes) {}

    /**
     * The id of the inbox a message of the current actor to the recipient goes in, made ready for it.
     */
    public function inboxIdFor(string $recipient): string
    {
        $inboxId = $this->inboxes->inboxIdOf($recipient);

        foreach ($this->journal->extensions()->implementing(MessagePreparation::class)->make() as $preparation) {
            $preparation->prepare($inboxId);
        }

        return $inboxId;
    }
}
