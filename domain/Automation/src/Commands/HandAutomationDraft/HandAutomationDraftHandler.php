<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\HandAutomationDraft;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\HandAutomationDraftData;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftHandover;

#[Handles(HandAutomationDraftCommand::class)]
final readonly class HandAutomationDraftHandler extends CommandHandler
{
    public function __construct(private DraftHandover $handover) {}

    /**
     * The agent reads of the draft with the next message it gets.
     */
    public function handle(AutomationDraft $draft, HandAutomationDraftData $data): void
    {
        $this->handover->give($draft, 'automation.prompts.handed', $data->timezone);
    }
}
