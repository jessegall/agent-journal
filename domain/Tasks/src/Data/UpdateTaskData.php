<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a task: each part left out stays as it is.
 */
final class UpdateTaskData extends Data
{
    public function __construct(
        #[Max(200)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $brief = new Optional(),
        public readonly TaskStatus|Optional $status = new Optional(),
        public readonly string|Optional $outcome = new Optional(),
    ) {}
}
