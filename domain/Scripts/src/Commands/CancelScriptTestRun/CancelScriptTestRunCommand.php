<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CancelScriptTestRun;

use App\Bus\Attributes\HandledBy;
use Domain\Scripts\ScriptCommand;

/**
 * Cancels one script test run. Only AdvanceScriptTestStep, CancelScriptTest run it.
 *
 * @extends ScriptCommand<null>
 */
#[HandledBy(CancelScriptTestRunHandler::class)]
final readonly class CancelScriptTestRunCommand extends ScriptCommand
{
    public function __construct(public string $runId) {}
}
