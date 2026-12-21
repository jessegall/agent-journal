<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Http\Menus\AccountMenu;
use App\Http\Menus\Data\MenuData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the shell every signed-in page sits in: its sidebar, top bar, search, project choice and menus.
 */
#[TypeScript]
final class ShellData extends JournalData
{
    /**
     * @param  string  $actionsLabel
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
     * @param  string  $accountLabel
     * @param  string  $pagesLabel
     * @param  string  $ownerLabel
     * @param  string  $memberLabel
     * @param  string  $reconnecting
     * @param  string  $retry
     * @param  MenuData  $accountMenu
     * @param  ShellMenuData  $menu
     * @param  list<string>  $menuOwners
     * @param  list<string>  $projectFolders  where the projects stand; a * stands for any one name
     */
    public function __construct(
        public readonly string $actionsLabel,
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
        public readonly string $accountLabel,
        public readonly string $pagesLabel,
        public readonly string $ownerLabel,
        public readonly string $memberLabel,
        public readonly string $reconnecting,
        public readonly string $retry,
        public readonly MenuData $accountMenu,
        public readonly ShellMenuData $menu,
        public readonly array $menuOwners,
        public readonly array $projectFolders,
    ) {}

    /**
     * The shell's texts, with the address signing out goes to and the folders of the domains whose menu actions run.
     *
     * @param  string  $signOutHref
     * @param  list<string>  $menuOwners
     * @param  list<string>  $projectFolders
     * @return self
     */
    public static function withSignOut(string $signOutHref, array $menuOwners, array $projectFolders): self
    {
        return new self(
            actionsLabel: __('core.app_context.shell.with_sign_out.actions_label'),
            searchLabel: __('core.app_context.shell.with_sign_out.search_label'),
            searchResultsLabel: __('core.app_context.shell.with_sign_out.search_results_label'),
            filterLabel: __('core.app_context.shell.with_sign_out.filter_label'),
            filterActiveLabel: __('core.app_context.shell.with_sign_out.filter_active_label'),
            searchInLabel: __('core.app_context.shell.with_sign_out.search_in_label'),
            allRecordsLabel: __('core.app_context.shell.with_sign_out.all_records_label'),
            searchingOnlyLabel: __('core.app_context.shell.with_sign_out.searching_only_label'),
            removeFilterLabel: __('core.app_context.shell.with_sign_out.remove_filter_label'),
            filteredPlaceholder: __('core.app_context.shell.with_sign_out.filtered_placeholder'),
            searchHint: __('core.app_context.shell.with_sign_out.search_hint'),
            noResultsLabel: __('core.app_context.shell.with_sign_out.no_results_label'),
            expandSidebar: __('core.app_context.shell.with_sign_out.expand_sidebar'),
            collapseSidebar: __('core.app_context.shell.with_sign_out.collapse_sidebar'),
            accountLabel: __('core.app_context.shell.with_sign_out.account_label'),
            pagesLabel: __('core.app_context.shell.with_sign_out.pages_label'),
            ownerLabel: __('core.app_context.shell.with_sign_out.owner_label'),
            memberLabel: __('core.app_context.shell.with_sign_out.member_label'),
            reconnecting: __('core.app_context.shell.with_sign_out.reconnecting'),
            retry: __('core.app_context.shell.with_sign_out.retry'),
            accountMenu: AccountMenu::of($signOutHref),
            menu: ShellMenuData::texts(),
            menuOwners: $menuOwners,
            projectFolders: $projectFolders,
        );
    }
}
