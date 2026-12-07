<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class AdvanceScriptTestStepCommand extends ScriptCommand
{
    public function __construct(public string $runId) {}
}
