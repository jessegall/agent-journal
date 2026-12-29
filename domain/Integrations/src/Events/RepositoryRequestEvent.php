<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;

/**
 * Something that happened to what the user of an account is asked for a chat.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
#[PlacedIn(RepositoryRequest::class, 'requestId')]
#[PlacedIn(IntegrationAccount::class, 'accountId')]
interface RepositoryRequestEvent extends BusMessage
{
    public string $requestId { get; }

    public string $inboxId { get; }

    public string $accountId { get; }
}
