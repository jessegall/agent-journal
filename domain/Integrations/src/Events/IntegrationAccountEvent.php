<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Something happened to an integration account.
 */
#[PlacedIn(IntegrationAccount::class, 'accountId')]
interface IntegrationAccountEvent extends BusMessage
{
    /**
     * The id of the account the event is about.
     */
    public string $accountId { get; }

    /**
     * The actor the event is about.
     */
    public string $actorId { get; }

    /**
     * The number the record goes by.
     */
    public int $number { get; }
}
