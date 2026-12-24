<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Gives a run that did its work, or failed to, its line in the chat its automation stands in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ShowAutomationRun
{
    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * Writes the line as the journal; none for a run nobody asked for any more, or of an automation elsewhere.
     */
    public function handle(AutomationRunEnded $ended): void
    {
        $place = RecordReference::fromText($ended->place);

        if (in_array($ended->status, [RunStatus::Cancelled, RunStatus::Skipped], true)
            || ! $place->isOf(Inbox::class)) {
            return;
        }

        $data = CreateChatMarkData::ofRecord(RecordReference::to(AutomationRun::class, $ended->runId));

        $this->current->actingAsJournal(
            fn () => $this->commands->dispatch(new CreateChatMarkCommand($place->id, $data)),
        );
    }
}
