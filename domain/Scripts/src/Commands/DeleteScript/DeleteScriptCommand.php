<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScript;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * Deletes a script.
 */
final readonly class DeleteScriptCommand extends ScriptCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
