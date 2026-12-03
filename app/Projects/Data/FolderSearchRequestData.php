<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;

final class FolderSearchRequestData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $within,
        public readonly int $requestedAt,
    ) {}
}
