<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReconcileSubagents;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal's sweep of delegated jobs: overdue jobs end as timed out, and lost child session starts and stops are
 * tried again. The answer is how many jobs it touched.
 *
 * @extends Command<int>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class ReconcileSubagentsCommand extends Command {}
