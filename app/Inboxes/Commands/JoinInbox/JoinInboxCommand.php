<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\InboxCommand;
use App\Inboxes\InboxTarget;
use App\Inboxes\Policies\InboxPolicy;
use App\Inboxes\ReadsInboxTarget;

/**
 * Attaches the actor to the inbox.
 *
 * @extends InboxCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class JoinInboxCommand extends InboxCommand implements InboxTarget
{
    use ReadsInboxTarget;

    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
