<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResourcesFromModels;

use Spatie\LaravelData\Data;

/**
 * A shelf as it is sent out.
 */
final class ShelfResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $label,
    ) {}
}
