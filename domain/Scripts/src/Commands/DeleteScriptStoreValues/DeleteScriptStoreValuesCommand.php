<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValues;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Deletes every value the script keeps for itself and for the actor, so its stores start again; shared values stay, and
 * so does what it keeps for others.
 *
 * @extends ScriptCommand<ScriptResource>
 */
#[PageCommand]
#[Policy(Script::class, Authorize::Update)]
final readonly class DeleteScriptStoreValuesCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
