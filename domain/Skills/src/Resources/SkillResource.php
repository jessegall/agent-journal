<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use Spatie\LaravelData\Data;

/**
 * A skill as it is sent out.
 */
final class SkillResource extends Data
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
