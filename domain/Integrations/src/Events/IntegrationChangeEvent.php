<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Integrations\Models\IntegrationChange;

/**
 * Something that happened to a change an agent prepared.
 */
#[PlacedIn(IntegrationChange::class, 'changeId')]
interface IntegrationChangeEvent extends BusMessage
{
    public string $changeId { get; }

    public string $actorId { get; }
}
