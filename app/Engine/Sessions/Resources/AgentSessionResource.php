<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use Spatie\LaravelData\Data;

/**
 * An actor's session as it is sent out.
 */
final class AgentSessionResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $driver,
        public readonly string $providerSessionId,
    ) {}
}
