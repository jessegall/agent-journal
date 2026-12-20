import type { MenuActionData, MenuItemData, ShellData } from "@/generated/types/all";

function menuItem(key: string, label: string, icon: MenuItemData["icon"], action: object): MenuItemData {
    return {
        key,
        label,
        icon,
        action: action as MenuActionData,
        items: [],
        disabledReason: null,
        dangerous: false,
        shortcut: null,
        display: null,
    };
}

export const shell: ShellData = {
    breadcrumbLabel: "Breadcrumb",
    actionsLabel: "Shell actions",
    searchLabel: "Search",
    searchResultsLabel: "Search results",
    filterLabel: "Filter by type",
    filterActiveLabel: "Filter: {type}",
    searchInLabel: "Search in",
    allRecordsLabel: "All records",
    searchingOnlyLabel: "Searching only",
    removeFilterLabel: "Remove the filter",
    filteredPlaceholder: "Search {type}",
    searchHint: "Type at least two characters to search.",
    noResultsLabel: "No records match.",
    expandSidebar: "Expand sidebar",
    collapseSidebar: "Collapse sidebar",
    accountLabel: "Account",
    pagesLabel: "Pages",
    ownerLabel: "Owner",
    memberLabel: "Folder member",
    focusModeLabel: "Focus mode",
    leaveFocusModeLabel: "Leave focus mode",
    reconnecting: "Reconnecting…",
    retry: "Retry",
    accountMenu: {
        key: "account",
        subject: "",
        groups: [
            {
                key: "scheme",
                items: [
                    menuItem("scheme-system", "System", "monitor", { type: "appearance", scheme: "system" }),
                    menuItem("scheme-light", "Light", "sun", { type: "appearance", scheme: "light" }),
                    menuItem("scheme-dark", "Dark", "moon", { type: "appearance", scheme: "dark" }),
                ],
            },
            {
                key: "browser",
                items: [
                    menuItem("full-screen", "Full screen", "wide", { type: "full-screen" }),
                    menuItem("keyboard-help", "Keyboard shortcuts", "keyboard", { type: "keyboard-help" }),
                ],
            },
            {
                key: "sign-out",
                items: [
                    {
                        key: "sign-out",
                        label: "Sign out",
                        icon: "sign-out",
                        action: {
                            type: "page",
                            page: {
                                label: "Sign out",
                                href: "/logout",
                                icon: null,
                                dialog: null,
                                isDrafted: false,
                                options: [],
                                optionsLabel: null,
                                only: [],
                                method: "post",
                                confirm: null,
                                isDownload: false,
                                isDangerous: false,
                                disabledReason: null,
                                key: "/logout",
                            },
                        } as MenuActionData,
                        items: [],
                        disabledReason: null,
                        dangerous: false,
                        shortcut: null,
                        display: null,
                    },
                ],
            },
        ],
        forms: [],
    },
    menu: {
        label: "Actions",
        openPage: "This page",
        moreActionsFor: "More actions for :subject",
        loading: "Reading the actions…",
        empty: "No actions here",
        unavailable: "This item is no longer available.",
        failed: "The actions could not be read.",
        back: "Back",
    },
    menuOwners: [],
};
