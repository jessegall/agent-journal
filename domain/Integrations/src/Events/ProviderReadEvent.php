<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Something that happened to what is read at the service of an account.
 */
#[PlacedIn(IntegrationAccount::class, 'accountId')]
interface ProviderReadEvent extends BusMessage
{
    public string $accountId { get; }
}
