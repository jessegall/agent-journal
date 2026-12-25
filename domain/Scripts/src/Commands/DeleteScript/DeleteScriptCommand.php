<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * Deletes a script.
 *
 * @extends ScriptCommand<void>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Script::class, Authorize::Delete)]
final readonly class DeleteScriptCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
