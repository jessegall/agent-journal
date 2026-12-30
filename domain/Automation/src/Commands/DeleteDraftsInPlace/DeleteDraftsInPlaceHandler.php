<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\DeleteDraftsInPlace;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\RunWaiterReader;

#[Handles(DeleteDraftsInPlaceCommand::class)]
final readonly class DeleteDraftsInPlaceHandler extends CommandHandler
{
    public function __construct(private RunWaiterReader $waiters) {}

    /**
     * Deletes the drafts together, after the hidden automations they were tried with.
     */
    public function handle(DeleteDraftsInPlaceCommand $command): void
    {
        $trialIds = AutomationDraft::query()->where('place', $command->place)->textsOf('automation_id');

        foreach (Automation::query()->whereKey($trialIds)->inPartsById() as $trial) {
            $trial->remove($this->waiters);
        }

        AutomationDraft::deleteIn($command->place);
    }
}
