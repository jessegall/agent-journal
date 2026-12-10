<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new project is made with.
 */
final class CreateProjectData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(400)]
        public readonly string $folder,
    ) {}
}
