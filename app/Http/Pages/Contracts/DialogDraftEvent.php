<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an agent's draft of a creation dialog; the list pages reload their draft when it does.
 */
interface DialogDraftEvent extends BusMessage
{
    /**
     * The id of the draft the event is about.
     */
    public string $draftId { get; }
}
