<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdvanceScriptTestStep;

use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<bool>
 */
final readonly class AdvanceScriptTestStepCommand extends ScriptCommand
{
    public function __construct(public string $runId) {}
}
