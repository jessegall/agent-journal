<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomationDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;

#[Handles(DeleteAutomationDraftCommand::class)]
final readonly class DeleteAutomationDraftHandler extends CommandHandler
{
    /**
     * Deletes the draft and the hidden automation it was tried with.
     */
    public function handle(DeleteAutomationDraftCommand $command, AutomationDraft $draft): void
    {
        foreach ($draft->lockedTrial() as $trial) {
            $trial->delete();
        }

        $draft->delete();
    }
}
