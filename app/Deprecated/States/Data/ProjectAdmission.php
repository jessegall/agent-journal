<?php

declare(strict_types=1);

namespace App\Deprecated\States\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class ProjectAdmission extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $revision,
        public readonly string $folder,
    ) {}
}
