<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\CreateScriptData;

/**
 * Saves a script.
 */
final readonly class CreateScriptCommand extends ScriptCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateScriptData $data,
    ) {}
}
