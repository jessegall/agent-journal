<?php

declare(strict_types=1);

namespace App\Inboxes\Concerns;

use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Assign\AssigneeIdentity;

/**
 * Reads the named inbox an assignee names, locked, refusing one that is missing or bound to no name.
 *
 * @deprecated
 */
trait ResolvesNamedInboxes
{
    /**
     * @throws AssigneeUnavailable
     */
    private static function lockedNamedInboxOf(AssigneeIdentity $assignee): Inbox
    {
        $unavailable = AssigneeUnavailable::forActor($assignee);
        $inbox = InboxResolver::option($assignee->id)->locked()->resolve();

        return $inbox->filter(static fn (Inbox $found) => $found->isNamed())->getOrThrow($unavailable);
    }
}
