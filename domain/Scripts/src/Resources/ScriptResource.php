<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A script as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptResource extends Resource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $source,
    ) {}
}
