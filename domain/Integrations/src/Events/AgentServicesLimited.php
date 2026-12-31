<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The list of services of an agent was set or taken away.
 */
final readonly class AgentServicesLimited implements BusMessage
{
    public function __construct(public string $actorId) {}
}
