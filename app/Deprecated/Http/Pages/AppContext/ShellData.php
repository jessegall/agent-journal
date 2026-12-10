<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\AppContext;

use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ShellData extends Data
{
    /**
     * @param  array<string, string>  $schemes
     */
    public function __construct(
        public readonly string $breadcrumbLabel,
        public readonly string $actionsLabel,
        public readonly string $projectsLabel,
        public readonly string $chooseProjectLabel,
        public readonly string $allProjects,
        public readonly string $allProjectsHint,
        public readonly string $searchLabel,
        public readonly string $searchResultsLabel,
        public readonly string $filterLabel,
        public readonly string $filterActiveLabel,
        public readonly string $searchInLabel,
        public readonly string $allRecordsLabel,
        public readonly string $searchingOnlyLabel,
        public readonly string $removeFilterLabel,
        public readonly string $filteredPlaceholder,
        public readonly string $searchHint,
        public readonly string $commandsLabel,
        public readonly string $keyboardHelpLabel,
        public readonly string $expandSidebar,
        public readonly string $collapseSidebar,
        public readonly string $accountLabel,
        public readonly string $pagesLabel,
        public readonly string $ownerLabel,
        public readonly string $memberLabel,
        public readonly string $schemeLabel,
        public readonly array $schemes,
        public readonly string $fullScreenLabel,
        public readonly string $focusModeLabel,
        public readonly string $leaveFocusModeLabel,
        public readonly string $reconnecting,
        public readonly string $retry,
        public readonly PageActionData $signOut,
    ) {}
}
