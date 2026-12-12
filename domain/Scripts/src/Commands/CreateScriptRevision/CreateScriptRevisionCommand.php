<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptRevision;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * Saves the script's working copy as its next revision, which becomes the source the journal runs; refused while the
 * working copy does not compile.
 */
final readonly class CreateScriptRevisionCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
