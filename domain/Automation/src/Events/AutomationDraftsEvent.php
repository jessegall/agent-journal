<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Automation\Models\AutomationDraft;

/**
 * Something happened to several drafts of one place at once.
 */
#[PlacedIn(property: 'place')]
#[PlacedIn(AutomationDraft::class, 'draftIds')]
interface AutomationDraftsEvent extends BusMessage
{
    /**
     * The ids of the drafts the event is about.
     *
     * @var list<string>
     */
    public array $draftIds { get; }

    /**
     * The record the drafts stand in, written type:id.
     */
    public string $place { get; }
}
