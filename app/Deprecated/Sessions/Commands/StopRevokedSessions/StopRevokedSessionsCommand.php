<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopRevokedSessions;

use App\Deprecated\Sessions\SessionCommand;
use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * The journal stops every running session started from a profile revision that was retired: each records its
 * departure first, so it ends even when its driver or its stack is gone.
 *
 * @extends SessionCommand<int>
 *
 * @deprecated
 */
final readonly class StopRevokedSessionsCommand extends SessionCommand
{
    public function __construct(
        public StartProfileKey $profileKey,
        public int $revision,
    ) {}
}
