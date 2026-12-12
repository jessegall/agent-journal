<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new repository import is made with: the repository, written owner/name.
 */
final class CreateRepositoryImportData extends JournalData
{
    public function __construct(
        #[Max(200)]
        public readonly string $repository,
    ) {}
}
