<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * An actor as it is sent out: its id.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ActorResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}
}
