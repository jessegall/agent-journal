<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a project: each part left out stays as it is.
 */
final class UpdateProjectData extends Data
{
    public function __construct(
        #[Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(400)]
        public readonly string|Optional $folder = new Optional(),
    ) {}
}
