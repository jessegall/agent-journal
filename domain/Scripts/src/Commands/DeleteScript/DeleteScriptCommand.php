<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * Deletes a script.
 *
 * @extends ScriptCommand<void>
 */
final readonly class DeleteScriptCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
