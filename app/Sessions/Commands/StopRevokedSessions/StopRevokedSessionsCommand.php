<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal stops every running session started from a profile revision that was retired: each records its
 * departure first, so it ends even when its driver or its stack is gone.
 *
 * @extends Command<int>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class StopRevokedSessionsCommand extends Command
{
    public function __construct(
        public string $profileKey,
        public int $revision,
    ) {}
}
