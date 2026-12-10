<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourcesFromModels;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A shelf as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ShelfResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $label,
    ) {}
}
