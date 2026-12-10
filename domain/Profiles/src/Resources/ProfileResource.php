<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A profile as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProfileResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $program,
        public readonly string $model,
        public readonly string $brief,
    ) {}
}
