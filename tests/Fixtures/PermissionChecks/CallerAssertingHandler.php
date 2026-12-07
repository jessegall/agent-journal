<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;

/**
 * Hands the caller to an assert: a check a policy should make.
 */
final readonly class CallerAssertingHandler
{
    public function rename(Inbox $inbox, Command $command): void
    {
        self::assertMember($inbox, $command->actor());
        $inbox->rename('Renamed');
    }

    private static function assertMember(Inbox $inbox, ActorReference $member): void
    {
        if ($inbox->activeMemberOf($member)->isEmpty()) {
            throw InboxUnavailable::forId($inbox->id);
        }
    }
}
