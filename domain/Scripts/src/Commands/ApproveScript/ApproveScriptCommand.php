<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\ApproveScript;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Lets the newest version of a script an agent wrote run for others than that agent.
 *
 * @extends ScriptCommand<ScriptResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class ApproveScriptCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
