<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Attributes\RepositoryName;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new repository import is made with: the repository, written owner/name.
 */
final class CreateRepositoryImportData extends JournalData
{
    public function __construct(
        #[Max(200), RepositoryName]
        public readonly string $repository,
    ) {}
}
