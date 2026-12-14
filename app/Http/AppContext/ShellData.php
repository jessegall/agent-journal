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
     * @param  string  $breadcrumbLabel
     * @param  string  $actionsLabel
     * @param  string  $projectsLabel
     * @param  string  $chooseProjectLabel
     * @param  string  $allProjects
     * @param  string  $allProjectsHint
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
     * @param  string  $keyboardHelpLabel
     * @param  string  $expandSidebar
     * @param  string  $collapseSidebar
     * @param  string  $accountLabel
     * @param  string  $pagesLabel
     * @param  string  $ownerLabel
     * @param  string  $memberLabel
     * @param  string  $schemeLabel
     * @param  array<string, string>  $schemes
     * @param  string  $fullScreenLabel
     * @param  string  $focusModeLabel
     * @param  string  $leaveFocusModeLabel
     * @param  string  $reconnecting
     * @param  string  $retry
     * @param  PageActionData  $signOut
     * @param  ShellMenuData  $menu
     * @param  list<string>  $menuOwners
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
        public readonly ShellMenuData $menu,
        public readonly array $menuOwners,
    ) {}

    /**
     * The shell's texts, with the address signing out goes to and the folders of the domains whose menu actions run.
     *
     * @param  string  $signOutHref
     * @param  list<string>  $menuOwners
     * @return self
     */
    public static function withSignOut(string $signOutHref, array $menuOwners): self
    {
        $signOut = PageActionData::visit(__('core.app_context.shell.with_sign_out.label'), $signOutHref);

        return new self(
            breadcrumbLabel: __('core.app_context.shell.with_sign_out.breadcrumb_label'),
            actionsLabel: __('core.app_context.shell.with_sign_out.actions_label'),
            projectsLabel: __('core.app_context.shell.with_sign_out.projects_label'),
            chooseProjectLabel: __('core.app_context.shell.with_sign_out.choose_project_label'),
            allProjects: __('core.app_context.shell.with_sign_out.all_projects'),
            allProjectsHint: __('core.app_context.shell.with_sign_out.all_projects_hint'),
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
            keyboardHelpLabel: __('core.app_context.shell.with_sign_out.keyboard_help_label'),
            expandSidebar: __('core.app_context.shell.with_sign_out.expand_sidebar'),
            collapseSidebar: __('core.app_context.shell.with_sign_out.collapse_sidebar'),
            accountLabel: __('core.app_context.shell.with_sign_out.account_label'),
            pagesLabel: __('core.app_context.shell.with_sign_out.pages_label'),
            ownerLabel: __('core.app_context.shell.with_sign_out.owner_label'),
            memberLabel: __('core.app_context.shell.with_sign_out.member_label'),
            schemeLabel: __('core.app_context.shell.with_sign_out.scheme_label'),
            schemes: [
                'system' => 'System',
                'light' => 'Light',
                'dark' => 'Dark',
            ],
            fullScreenLabel: __('core.app_context.shell.with_sign_out.full_screen_label'),
            focusModeLabel: __('core.app_context.shell.with_sign_out.focus_mode_label'),
            leaveFocusModeLabel: __('core.app_context.shell.with_sign_out.leave_focus_mode_label'),
            reconnecting: 'Reconnecting…',
            retry: 'Retry',
            signOut: $signOut,
            menu: ShellMenuData::texts(),
            menuOwners: $menuOwners,
        );
    }
}
