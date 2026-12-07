<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Records\Exceptions\RecordUnavailable;

/**
 * Asks about the caller and refuses or stops: once through a parameter, once through actor().
 */
final readonly class CallerRefusingHandler
{
    public function refuseOutsider(Inbox $inbox, ActorReference $caller): void
    {
        if (! $inbox->hasActiveMember($caller)) {
            throw RecordUnavailable::forActor($caller);
        }
    }

    public function skipOutsider(Inbox $inbox, Command $command): void
    {
        $actor = $command->actor();

        if (! $inbox->hasActiveMember($actor)) {
            return;
        }

        $inbox->touch();
    }
}
