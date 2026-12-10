<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\HandOverInbox;

use App\Actors\ActorReference;
use App\Inboxes\InboxCommand;

/**
 * Hands the inbox from one actor to another: the new actor joins and the old one leaves.
 *
 * @extends InboxCommand<null>
 *
 * @deprecated
 */
final readonly class HandOverInboxCommand extends InboxCommand
{
    public function __construct(
        public string $inboxId,
        public ActorReference $from,
        public ActorReference $to
    ) {}
}
