<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the shell every signed-in page sits in: its sidebar, top bar, search, project choice and menus.
 */
#[TypeScript]
final class ShellData extends JournalData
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
        public readonly string $noResultsLabel,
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

    /**
     * The shell's texts, with the address signing out goes to.
     */
    public static function withSignOut(string $signOutHref): self
    {
        $signOut = PageActionData::visit('Sign out', $signOutHref);

        return new self(
            breadcrumbLabel: 'Breadcrumb',
            actionsLabel: 'Shell actions',
            projectsLabel: 'Projects',
            chooseProjectLabel: 'Choose the project you see',
            allProjects: 'All projects',
            allProjectsHint: 'every project and Global',
            searchLabel: 'Search',
            searchResultsLabel: 'Search results',
            filterLabel: 'Filter',
            filterActiveLabel: 'Filtered',
            searchInLabel: 'Search in',
            allRecordsLabel: 'Everything',
            searchingOnlyLabel: 'Searching only',
            removeFilterLabel: 'Remove the filter',
            filteredPlaceholder: 'Search the filtered records',
            searchHint: 'Type at least two characters to search.',
            noResultsLabel: 'No records match.',
            keyboardHelpLabel: 'Keyboard help',
            expandSidebar: 'Show the page names',
            collapseSidebar: 'Hide the page names',
            accountLabel: 'Your account',
            pagesLabel: 'Pages',
            ownerLabel: 'Owner',
            memberLabel: 'Member',
            schemeLabel: 'Color scheme',
            schemes: [
                'system' => 'System',
                'light' => 'Light',
                'dark' => 'Dark',
            ],
            fullScreenLabel: 'Full screen',
            focusModeLabel: 'Focus mode',
            leaveFocusModeLabel: 'Leave focus mode',
            reconnecting: 'Reconnecting…',
            retry: 'Retry',
            signOut: $signOut,
        );
    }
}
