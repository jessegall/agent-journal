<?php

declare(strict_types=1);

namespace App\Engine\Presence\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * Whether an actor counts as online, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorPresenceResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly bool $isOnline,
    ) {}
}
