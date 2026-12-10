<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An actor's session as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentSessionResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $driver,
        public readonly string $providerSessionId,
    ) {}
}
