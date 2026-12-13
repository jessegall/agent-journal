<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The new status of an import, and why it failed when it did.
 */
final class UpdateRepositoryImportData extends JournalData
{
    public function __construct(
        public readonly RepositoryImportStatus $status,
        #[Present, Max(1000)]
        public readonly string $note = '',
    ) {}
}
