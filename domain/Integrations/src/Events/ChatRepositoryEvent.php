<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Something that happened to a repository on the list of a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
interface ChatRepositoryEvent extends BusMessage
{
    public string $repositoryId { get; }

    public string $inboxId { get; }
}
