<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\RepositoryImportStatus;

/**
 * The new status of an import.
 */
final class UpdateRepositoryImportData extends JournalData
{
    public function __construct(
        public readonly RepositoryImportStatus $status,
    ) {}
}
