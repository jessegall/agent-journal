<?php

declare(strict_types=1);

namespace Domain\Screenshots\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Screenshots\Models\BrowserInstall;

/**
 * Something that happened to the installation of the browser a chat asked for.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(BrowserInstall::class, 'installId')]
interface BrowserInstallEvent extends BusMessage
{
    public string $installId { get; }

    public string $inboxId { get; }
}
