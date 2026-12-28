<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;

/**
 * Something that happened to a call of an integration.
 */
#[PlacedIn(IntegrationCall::class, 'callId')]
#[PlacedIn(IntegrationAccount::class, 'accountId')]
interface IntegrationCallEvent extends BusMessage
{
    public string $callId { get; }

    public string $actorId { get; }

    public string $accountId { get; }
}
