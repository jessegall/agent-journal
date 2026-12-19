<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a repository holds now, as GitHub answered: its default branch and the commit at its tip.
 */
#[TypeScript]
final class RepositoryPreviewData extends JournalData
{
    /**
     * The short commit length.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(
        public readonly string $repository,
        public readonly string $branch,
        public readonly string $commit,
    ) {}

    /**
     * The title of the step that confirms the clone of the repository.
     */
    public function title(): string
    {
        return __('integrations.pages.setups.github_repository_preview.title', ['repository' => $this->repository]);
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

    /**
     * The line that says which branch and commit the clone takes.
     */
    public function line(): string
    {
        $commit = substr($this->commit, 0, self::SHORT_COMMIT_LENGTH);

        return __('integrations.pages.setups.github_repository_preview.line', [
            'branch' => $this->branch,
            'commit' => $commit,
        ]);
    }
}
