<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScriptTestRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptTestRunResource;

/**
 * Runs the script's working copy on the cases of a test and keeps what came of them; refused while it does not compile.
 *
 * @extends ScriptCommand<ScriptTestRunResource>
 */
final readonly class CreateScriptTestRunCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public CreateScriptTestRunData $data,
    ) {}
}
