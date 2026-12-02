<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopLapsedSubagents;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal stops every child agent whose parent's session ended or went quiet for the lease's length: the child's
 * live session is stopped and its job ends as failed, so no child goes on working for a parent that is gone. It
 * answers how many jobs it ended.
 *
 * @extends Command<int>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class StopLapsedSubagentsCommand extends Command {}
