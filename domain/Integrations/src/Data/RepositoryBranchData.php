<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A branch of a repository and the commit at its tip, as the field that chooses the branch shows it.
 */
#[TypeScript]
final class RepositoryBranchData extends JournalData
{
    private const int SHORT_COMMIT_LENGTH = 7;

    /**
     * The line that names the commit in short, or says that the repository is empty.
     */
    #[Computed]
    public string $line {
        get {
            return $this->commit->map(self::lineOf(...))->getOrElse(__('integrations.repository_branch.empty'));
        }
    }

    /**
     * @param  string  $name
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $commit,
    ) {}

    private static function lineOf(string $commit): string
    {
        $short = substr($commit, 0, self::SHORT_COMMIT_LENGTH);

        return __('integrations.repository_branch.line', ['commit' => $short]);
    }
}
