<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteAutomationDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\RunWaiterReader;

#[Handles(DeleteAutomationDraftCommand::class)]
final readonly class DeleteAutomationDraftHandler extends CommandHandler
{
    public function __construct(private RunWaiterReader $waiters) {}

    /**
     * Deletes the draft and the hidden automation it was tried with.
     */
    public function handle(AutomationDraft $draft): void
    {
        foreach ($draft->trial() as $trial) {
            $trial->remove($this->waiters);
        }

        $draft->delete();
    }
}
