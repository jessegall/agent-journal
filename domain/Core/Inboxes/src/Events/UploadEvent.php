<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox has a file more or a file less, or one of its files changed.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface UploadEvent extends BusMessage
{
    /**
     * The inbox the file was given in.
     */
    public string $inboxId { get; }
}
