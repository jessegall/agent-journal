<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A skill as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SkillResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $description,
        public readonly string $body,
    ) {}
}
