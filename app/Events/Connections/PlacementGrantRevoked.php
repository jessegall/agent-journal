<?php

declare(strict_types=1);

namespace App\Events\Connections;

/**
 * An agent's placement on a folder was revoked.
 */
final readonly class PlacementGrantRevoked implements ConnectionEvent
{
    public function __construct(public string $grantId, public string $agentId) {}
}
