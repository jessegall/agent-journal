<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An actor's session as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentSessionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $driver,
        #[ExternalId('the driver')]
        public readonly string $providerSessionId,
    ) {}
}
