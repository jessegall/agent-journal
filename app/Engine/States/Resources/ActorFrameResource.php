<?php

declare(strict_types=1);

namespace App\Engine\States\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A frame of an actor's stack as it is sent out: which state it holds and where.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorFrameResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $depth,
        public readonly string $type,
    ) {}
}
