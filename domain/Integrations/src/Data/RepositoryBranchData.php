<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A branch of a repository and the commit at its tip, as the field that chooses the branch shows it.
 */
#[TypeScript]
final class RepositoryBranchData extends JournalData
{
    /**
     * The short commit length.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    /**
     * The line that names the commit in short.
     */
    #[Computed]
    public string $line {
        get {
            $commit = substr($this->commit, 0, self::SHORT_COMMIT_LENGTH);

            return __('integrations.repository_branch.line', ['commit' => $commit]);
        }
    }

    public function __construct(
        public readonly string $name,
        public readonly string $commit,
    ) {}
}
