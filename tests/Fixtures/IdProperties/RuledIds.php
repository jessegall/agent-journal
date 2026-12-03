<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdProperties;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Data;

/**
 * Each id carries the rule of what it holds; a count and a key named for what they are need none.
 */
final class RuledIds extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Uuid]
        public readonly string|null $vendorSessionId,
        public readonly int $attemptCount,
        public readonly string $requestKey,
    ) {}
}
