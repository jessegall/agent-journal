<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a repository holds now, as GitHub answered: its default branch and the commit at its tip.
 */
#[TypeScript]
final class RepositoryPreviewData extends JournalData
{
    public function __construct(
        public readonly string $repository,
        public readonly string $branch,
        public readonly string $commit,
    ) {}
}
