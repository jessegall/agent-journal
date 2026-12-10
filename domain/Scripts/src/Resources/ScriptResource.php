<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use Spatie\LaravelData\Data;

/**
 * A script as it is sent out.
 */
final class ScriptResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $source,
    ) {}
}
