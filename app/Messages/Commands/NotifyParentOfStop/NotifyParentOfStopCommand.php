<?php

declare(strict_types=1);

namespace App\Messages\Commands\NotifyParentOfStop;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Enums\CommandEntry;
use App\Messages\MessageCommand;
use App\Support\Data\RecordIdentity;

/**
 * The journal notifies a parent agent, in its own inbox, that its child stopped: one message, written by the journal so
 * it never reads as the child's own words. The parent's personal inbox and the members who receive the notice are read
 * without locks.
 *
 * @extends MessageCommand<RecordIdentity>
 */
#[NeedsOneSnapshot]
#[HandledBy(NotifyParentOfStopHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'child stopped')]
final readonly class NotifyParentOfStopCommand extends MessageCommand
{
    public function __construct(
        public string $parentAgentId,
        public string $childAgentId,
        public string $sessionId,
    ) {}
}
