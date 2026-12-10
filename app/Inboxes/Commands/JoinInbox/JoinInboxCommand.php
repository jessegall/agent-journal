<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Actors\ActorReference;
use App\Inboxes\InboxCommand;

/**
 * Attaches the actor to the inbox.
 *
 * @extends InboxCommand<null>
 *
 * @deprecated
 */
final readonly class JoinInboxCommand extends InboxCommand
{
    public function __construct(public string $inboxId, public ActorReference $actor) {}
}
