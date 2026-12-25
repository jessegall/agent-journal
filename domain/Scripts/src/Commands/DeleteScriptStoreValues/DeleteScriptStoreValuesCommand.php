<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValues;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Deletes every value the script keeps for itself and for the actor, so its stores start again; shared values stay, and
 * so does what it keeps for others.
 *
 * @extends ScriptCommand<ScriptResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class DeleteScriptStoreValuesCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
