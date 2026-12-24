<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValue;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\ScriptStoreValue;

/**
 * Deletes the value a store keeps, so it starts at its first value again.
 *
 * @extends ScriptCommand<null>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteScriptStoreValueCommand extends ScriptCommand
{
    public function __construct(
        #[Target(ScriptStoreValue::class)]
        public string $storeValueId,
    ) {}
}
