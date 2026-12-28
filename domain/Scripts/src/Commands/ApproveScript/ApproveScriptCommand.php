<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\ApproveScript;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Lets the newest version of a script an agent wrote run for others than that agent.
 *
 * @extends ScriptCommand<ScriptResource>
 */
#[PageCommand]
#[Policy(Script::class, Authorize::Update)]
final readonly class ApproveScriptCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        #[Child(ScriptRevision::class)]
        public string $revisionId,
    ) {}
}
