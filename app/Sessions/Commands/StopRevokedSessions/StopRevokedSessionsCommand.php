<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopRevokedSessions;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sessions\SessionCommand;
use App\Sessions\Support\StartProfileKey;

/**
 * The journal stops every running session started from a profile revision that was retired: each records its
 * departure first, so it ends even when its driver or its stack is gone.
 *
 * @extends SessionCommand<int>
 */
#[HandledBy(StopRevokedSessionsHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'retired profile revision')]
final readonly class StopRevokedSessionsCommand extends SessionCommand
{
    public function __construct(
        public StartProfileKey $profileKey,
        public int $revision,
    ) {}
}
