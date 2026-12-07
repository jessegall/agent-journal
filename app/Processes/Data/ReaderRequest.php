<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

final class ReaderRequest extends Data
{
    public function __construct(
        public readonly string $projectId,
        public readonly string $shellRequestId,
    ) {}
}
