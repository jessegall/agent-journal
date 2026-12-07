<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;
use App\Inboxes\Policies\InboxPolicy;

/**
 * Attaches the actor to the inbox.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(JoinInboxHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class JoinInboxCommand extends InboxCommand
{
    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
