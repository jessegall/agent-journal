<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Http\Menus\Data\MenuData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the shell every signed-in page sits in: its sidebar, top bar, search, project choice and menus.
 */
#[TypeScript]
final class ShellData extends JournalData
{
    /**
     * @param  string  $searchLabel
     * @param  string  $searchResultsLabel
     * @param  string  $filterLabel
     * @param  string  $filterActiveLabel
     * @param  string  $searchInLabel
     * @param  string  $allRecordsLabel
     * @param  string  $searchingOnlyLabel
     * @param  string  $removeFilterLabel
     * @param  string  $filteredPlaceholder
     * @param  string  $searchHint
     * @param  string  $noResultsLabel
     * @param  string  $expandSidebar
     * @param  string  $collapseSidebar
     * @param  string  $pagesLabel
     * @param  string  $ownerLabel
     * @param  string  $memberLabel
     * @param  string  $reconnecting
     * @param  string  $retry
     * @param  MenuData  $journalMenu
     * @param  ShellMenuData  $menu
     * @param  list<string>  $menuOwners
     * @param  list<string>  $projectFolders  where the projects stand; a * stands for any one name
     */
    public function __construct(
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
        public readonly string $expandSidebar,
        public readonly string $collapseSidebar,
        public readonly string $pagesLabel,
        public readonly string $ownerLabel,
        public readonly string $memberLabel,
        public readonly string $reconnecting,
        public readonly string $retry,
        public readonly MenuData $journalMenu,
        public readonly ShellMenuData $menu,
        public readonly array $menuOwners,
        public readonly array $projectFolders,
    ) {}

    /**
     * The shell's texts, with the menu of the journal and the folders of the domains whose menu actions run.
     *
     * @param  MenuData  $journalMenu
     * @param  list<string>  $menuOwners
     * @param  list<string>  $projectFolders
     * @return self
     */
    public static function withMenu(MenuData $journalMenu, array $menuOwners, array $projectFolders): self
    {
        return new self(
            searchLabel: __('core.app_context.shell.search_label'),
            searchResultsLabel: __('core.app_context.shell.search_results_label'),
            filterLabel: __('core.app_context.shell.filter_label'),
            filterActiveLabel: __('core.app_context.shell.filter_active_label'),
            searchInLabel: __('core.app_context.shell.search_in_label'),
            allRecordsLabel: __('core.app_context.shell.all_records_label'),
            searchingOnlyLabel: __('core.app_context.shell.searching_only_label'),
            removeFilterLabel: __('core.app_context.shell.remove_filter_label'),
            filteredPlaceholder: __('core.app_context.shell.filtered_placeholder'),
            searchHint: __('core.app_context.shell.search_hint'),
            noResultsLabel: __('core.app_context.shell.no_results_label'),
            expandSidebar: __('core.app_context.shell.expand_sidebar'),
            collapseSidebar: __('core.app_context.shell.collapse_sidebar'),
            pagesLabel: __('core.app_context.shell.pages_label'),
            ownerLabel: __('core.app_context.shell.owner_label'),
            memberLabel: __('core.app_context.shell.member_label'),
            reconnecting: __('core.app_context.shell.reconnecting'),
            retry: __('core.frontend.words.retry'),
            journalMenu: $journalMenu,
            menu: ShellMenuData::texts(),
            menuOwners: $menuOwners,
            projectFolders: $projectFolders,
        );
    }
}
