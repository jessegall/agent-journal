<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new task is made with.
 */
final class CreateTaskData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string $title,
        public readonly string $brief,
    ) {}
}
