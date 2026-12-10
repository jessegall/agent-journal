<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use Carbon\CarbonImmutable;

/**
 * @deprecated
 */
final readonly class RecordMetadata
{
    public function __construct(
        public string $id,
        public CarbonImmutable|null $createdAt = null,
        public CarbonImmutable|null $updatedAt = null,
    ) {}
}
