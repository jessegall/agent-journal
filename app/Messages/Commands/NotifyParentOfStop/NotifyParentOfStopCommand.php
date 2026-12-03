<?php

declare(strict_types=1);

namespace App\Messages\Commands\NotifyParentOfStop;

use App\Bus\Attributes\Entry;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The journal notifies a parent agent, in its own inbox, that its child stopped: one message, written by the journal so
 * it never reads as the child's own words.
 *
 * @extends Command<string>
 */
#[RepeatableRead]
#[Entry(CommandEntry::DriverWorker)]
final readonly class NotifyParentOfStopCommand extends Command
{
    public function __construct(
        public string $parentAgentId,
        public string $childAgentId,
        public string $sessionId,
    ) {}
}
