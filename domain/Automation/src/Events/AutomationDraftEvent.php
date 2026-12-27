<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Automation\Models\AutomationDraft;

/**
 * Something happened to the draft of an automation.
 */
#[PlacedIn(property: 'place')]
#[PlacedIn(AutomationDraft::class, 'draftId')]
interface AutomationDraftEvent extends BusMessage
{
    /**
     * The id of the draft the event is about.
     */
    public string $draftId { get; }

    /**
     * The record the draft stands in, written type:id.
     */
    public string $place { get; }
}
