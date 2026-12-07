<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * The catalogue publication requested by one saved skill change.
 */
final class SkillRefreshRequestResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillRevisionId,
        public readonly bool $isRetirement,
        public readonly CarbonImmutable|null $publishedAt = null,
    ) {}
}
