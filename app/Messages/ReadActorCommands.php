<?php

declare(strict_types=1);

namespace App\Messages;

use App\Actors\Contracts\CurrentActor;
use App\Messages\Events\MessageRead;
use App\Messages\Exceptions\ReaderMismatch;

/**
 * Checks that the work a read leads to is dispatched by the reader itself: the actor in place is the read's reader, so
 * a reader never claims for someone else and no read escalates to the journal.
 */
final readonly class ReadActorCommands
{
    public function __construct(private CurrentActor $actors) {}

    /**
     * @throws ReaderMismatch
     */
    public function assertReader(MessageRead $read): void
    {
        if (! $this->actors->actor()->isSameAs($read->reader)) {
            throw ReaderMismatch::forRead($read->messageId);
        }
    }
}
