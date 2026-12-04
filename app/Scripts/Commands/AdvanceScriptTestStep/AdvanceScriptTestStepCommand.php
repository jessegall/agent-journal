<?php

declare(strict_types=1);

namespace App\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<bool>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class AdvanceScriptTestStepCommand extends Command
{
    public function __construct(public string $runId) {}
}
