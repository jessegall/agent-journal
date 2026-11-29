<?php

declare(strict_types=1);

namespace App\Projects\Commands\FinishProjectImport;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Projects\Enums\ProjectCloneResult;
use App\Support\Command;

/**
 * Takes the journal host's result of an import's clone: a published clone becomes one project with its environment
 * and main agent, a failure keeps its reason, and a result of an attempt no longer current is ignored. Run by the
 * journal itself when the host answers (internal, not exported). The answer is the project's id, none otherwise.
 *
 * @extends Command<string|null>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class FinishProjectImportCommand extends Command
{
    public function __construct(public string $importId, public int $attempt, public ProjectCloneResult $result) {}
}
