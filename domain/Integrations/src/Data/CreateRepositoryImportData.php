<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Attributes\RepositoryName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a new repository import is made with: the repository, written owner/name, and the branch and commit its preview
 * showed; without a commit, the tip of its default branch now.
 */
final class CreateRepositoryImportData extends JournalData
{
    public function __construct(
        #[Max(200), RepositoryName]
        public readonly string $repository,
        #[Present, Max(250)]
        public readonly string $branch = '',
        #[Present, Regex('/^([0-9a-f]{40}|[0-9a-f]{64})?$/')]
        public readonly string $commit = '',
    ) {}
}
