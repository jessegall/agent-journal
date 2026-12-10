<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;

/**
 * Changes a script.
 */
final readonly class UpdateScriptCommand extends ScriptCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Script::class)]
        public string $scriptId,
        public UpdateScriptData $data,
    ) {}
}
