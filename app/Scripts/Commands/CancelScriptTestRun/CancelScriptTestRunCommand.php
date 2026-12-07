<?php

declare(strict_types=1);

namespace App\Scripts\Commands\CancelScriptTestRun;

use App\Scripts\ScriptCommand;

/**
 * Cancels one script test run. Only AdvanceScriptTestStep, CancelScriptTest run it.
 *
 * @extends ScriptCommand<null>
 */
final readonly class CancelScriptTestRunCommand extends ScriptCommand
{
    public function __construct(public string $scriptTestRunId) {}
}
