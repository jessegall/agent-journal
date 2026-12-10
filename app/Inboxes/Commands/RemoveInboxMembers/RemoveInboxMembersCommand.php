<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RemoveInboxMembers;

use App\Actors\ActorReference;
use App\Inboxes\InboxCommand;

/**
 * Detaches each of the actors from the inbox, in one write.
 *
 * @extends InboxCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveInboxMembersCommand extends InboxCommand
{
    /**
     * @param  list<ActorReference>  $actors
     */
    public function __construct(public string $inboxId, public array $actors) {}
}
