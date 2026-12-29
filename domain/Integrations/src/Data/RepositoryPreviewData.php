<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a repository holds now, as GitHub answered: one of its branches and the commit at its tip, which a
 * repository without files does not have yet.
 */
#[TypeScript]
final class RepositoryPreviewData extends JournalData
{
    /**
     * @param  string  $repository
     * @param  string  $branch
     * @param  Option<string>  $commit
     */
    public function __construct(
        public readonly string $repository,
        public readonly string $branch,
        public readonly Option $commit,
    ) {}

    /**
     * The same repository and branch at the commit given, or at its own when none is given.
     *
     * @param  Option<string>  $commit
     * @return self
     */
    public function at(Option $commit): self
    {
        return self::from([
            'repository' => $this->repository,
            'branch' => $this->branch,
            'commit' => $commit->orElse($this->commit),
        ]);
    }

    /**
     * The branch as the field that chooses one shows it.
     */
    public function asBranch(): RepositoryBranchData
    {
        return RepositoryBranchData::from([
            'name' => $this->branch,
            'commit' => $this->commit,
        ]);
    }

    /**
     * The address the repository is cloned from.
     */
    public function remote(): string
    {
        return "https://github.com/{$this->repository}.git";
    }

    /**
     * The title of the step that confirms the clone of the repository.
     */
    public static function titleOf(string $repository): string
    {
        return __('integrations.pages.setups.github_repository_preview.title', ['repository' => $repository]);
    }

    /**
     * The button that confirms the clone.
     */
    public static function confirmAction(): SetupActionData
    {
        return SetupActionData::from([
            'label' => __('integrations.pages.setups.github_repository_preview.primary.label'),
        ]);
    }
}
