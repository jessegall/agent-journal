<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleWorktreeRemoval;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\WorktreeReceiptData;

/** @extends Command<null> */
#[Entry(CommandEntry::DriverWorker)]
final readonly class SettleWorktreeRemovalCommand extends Command
{
    public function __construct(public WorktreeReceiptData $receipt) {}
}
