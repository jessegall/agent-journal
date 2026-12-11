<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Enums\RepositoryImportStatus;
use Spatie\LaravelData\Data;

/**
 * The new status of an import.
 */
final class UpdateRepositoryImportData extends Data
{
    public function __construct(
        public readonly RepositoryImportStatus $status,
    ) {}
}
