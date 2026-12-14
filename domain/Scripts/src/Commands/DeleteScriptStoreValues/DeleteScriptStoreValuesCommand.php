<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValues;

use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

/**
 * Deletes every value the script keeps for itself and for each actor, so its stores start again; shared values stay.
 */
final readonly class DeleteScriptStoreValuesCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
    ) {}
}
