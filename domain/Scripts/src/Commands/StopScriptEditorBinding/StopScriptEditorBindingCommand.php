<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopScriptEditorBinding;

use App\Bus\Attributes\HandledBy;
use Domain\Scripts\ScriptCommand;

/**
 * Stops one script editor binding. Only the script editor commands that stop an editor run it.
 *
 * @extends ScriptCommand<null>
 */
#[HandledBy(StopScriptEditorBindingHandler::class)]
final readonly class StopScriptEditorBindingCommand extends ScriptCommand
{
    public function __construct(public string $agentId, public string $bindingId) {}
}
