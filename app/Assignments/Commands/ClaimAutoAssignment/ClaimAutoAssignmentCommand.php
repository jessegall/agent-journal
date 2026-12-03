<?php

declare(strict_types=1);

namespace App\Assignments\Commands\ClaimAutoAssignment;

use App\Assignments\AutoAssignmentOutcome;
use App\Bus\Attributes\Entry;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Support\AutoAssignmentKey;

/**
 * The holder's work count and the pool of eligible candidates are read without locking each row.
 *
 * @extends Command<AutoAssignmentOutcome>
 */
#[ReadsOneSnapshot]
#[Entry(CommandEntry::EngineCleanup)]
final readonly class ClaimAutoAssignmentCommand extends Command
{
    public function __construct(public AutoAssignmentKey $key) {}
}
