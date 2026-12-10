<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Enums\RepositoryImportStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The new status of an import and, once it was cloned, the project it became.
 */
final class UpdateRepositoryImportData extends Data
{
    public function __construct(
        public readonly RepositoryImportStatus $status,
        #[Ulid]
        public readonly string|Optional $projectId = new Optional(),
    ) {}
}
