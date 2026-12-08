<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<bool>
 */
#[HandledBy(AdvanceScriptTestStepHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'script rehearsal')]
final readonly class AdvanceScriptTestStepCommand extends ScriptCommand
{
    public function __construct(public string $runId) {}
}
