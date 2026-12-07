<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Inboxes\Models\Inbox;

/**
 * Hands the caller to an assert on the record: a check a policy should make.
 */
final readonly class CallerAssertingHandler
{
    public function rename(Inbox $inbox, Command $command): void
    {
        $inbox->assertChangeableBy($command->actor());
    }
}
