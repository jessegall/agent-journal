<?php

declare(strict_types=1);

namespace Domain\Autofill\Events;

use App\Http\Pages\Contracts\DialogDraftEvent;

/**
 * Something happened to a draft.
 */
interface DraftEvent extends DialogDraftEvent
{
    /**
     * The id of the draft the event is about.
     */
    public string $draftId { get; }
}
