<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\HandOverInbox;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;
use App\Inboxes\Policies\InboxPolicy;

/**
 * Hands the inbox from one actor to another: the new actor joins and the old one leaves.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(HandOverInboxHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class HandOverInboxCommand extends InboxCommand
{
    public function __construct(
        public string $inboxId,
        public ActorReference $from,
        public ActorReference $to
    ) {}
}
