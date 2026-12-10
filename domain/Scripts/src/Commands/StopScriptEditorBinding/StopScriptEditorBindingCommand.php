<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopScriptEditorBinding;

use Domain\Scripts\ScriptCommand;

/**
 * Stops one script editor binding. Only the script editor commands that stop an editor run it.
 *
 * @extends ScriptCommand<null>
 *
 * @deprecated
 */
final readonly class StopScriptEditorBindingCommand extends ScriptCommand
{
    public function __construct(public string $agentId, public string $bindingId) {}
}
