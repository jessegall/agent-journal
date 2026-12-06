<?php

declare(strict_types=1);

namespace App\Messages\Commands\NotifyParentOfStop;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The journal notifies a parent agent, in its own inbox, that its child stopped: one message, written by the journal so
 * it never reads as the child's own words. The parent's personal inbox and the members who receive the notice are read
 * without locks.
 *
 * @extends Command<string>
 */
#[ReadsOneSnapshot]
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class NotifyParentOfStopCommand extends Command
{
    public function __construct(
        public string $parentAgentId,
        public string $childAgentId,
        public string $sessionId,
    ) {}
}
