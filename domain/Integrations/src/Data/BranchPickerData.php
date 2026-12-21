<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The field that chooses the branch to clone, in the setup and in the add project dialog: the branches and its texts.
 */
#[TypeScript]
final class BranchPickerData extends JournalData
{
    #[Computed]
    public string $label {
        get => __('integrations.pages.setups.github_repository_preview.branch_label');
    }

    #[Computed]
    public string $searchLabel {
        get => __('integrations.pages.setups.github_repository_preview.search_label');
    }

    /**
     * @param  list<RepositoryBranchData>  $branches
     */
    public function __construct(
        #[DataCollectionOf(RepositoryBranchData::class)]
        public readonly array $branches,
    ) {}

    /**
     * The line under the step's title.
     */
    public static function line(): string
    {
        return __('integrations.pages.setups.github_repository_preview.line');
    }
}
