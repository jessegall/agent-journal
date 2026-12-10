<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\CreateScriptData;

/**
 * Saves a script.
 */
final readonly class CreateScriptCommand extends ScriptCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateScriptData $data,
    ) {}
}
