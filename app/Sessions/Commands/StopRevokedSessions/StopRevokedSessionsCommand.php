<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Profiles\ProfileKey;

/**
 * The journal stops every running session started from a profile revision that was retired: each records its
 * departure first, so it ends even when its driver or its stack is gone.
 *
 * @extends Command<int>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StopRevokedSessionsCommand extends Command
{
    public function __construct(
        public ProfileKey $profileKey,
        public int $revision,
    ) {}
}
