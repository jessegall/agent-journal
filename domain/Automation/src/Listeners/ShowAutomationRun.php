<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Gives a run that did its work, or failed to, its line in the chat its automation stands in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowAutomationRun
{
    public function __construct(private ChatApi $chats, private CurrentActor $current) {}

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

        $run = RecordReference::to(AutomationRun::class, $ended->runId);

        $this->current->actingAsJournal(fn () => $this->chats->showRecord($place->id, $run));
    }
}
