<?php

declare(strict_types=1);

namespace Domain\Agents\Resources;

use Spatie\LaravelData\Data;

/**
 * An agent as it is sent out.
 */
final class AgentResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $driver,
        public readonly string $model,
    ) {}
}
