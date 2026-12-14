<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\DeleteScriptStoreValue;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Models\ScriptStoreValue;

#[Handles(DeleteScriptStoreValueCommand::class)]
final readonly class DeleteScriptStoreValueHandler extends CommandHandler
{
    /**
     * Deletes the value.
     */
    public function handle(ScriptStoreValue $storeValue): void
    {
        $storeValue->delete();
    }
}
