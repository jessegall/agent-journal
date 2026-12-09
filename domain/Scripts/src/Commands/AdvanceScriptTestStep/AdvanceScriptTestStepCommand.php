<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use App\Bus\Attributes\HandledBy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<bool>
 */
#[HandledBy(AdvanceScriptTestStepHandler::class)]
final readonly class AdvanceScriptTestStepCommand extends ScriptCommand
{
    public function __construct(public string $runId) {}
}
