<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent was shown that it may not stop before a required goal.
 */
final readonly class RequiredStopRefused implements BusMessage
{
    public function __construct(public string $actorId) {}
}
