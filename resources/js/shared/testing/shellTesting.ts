import type { MenuActionData, MenuItemData, ShellData } from "@/generated/types/all";

function menuItem(key: string, label: string, icon: MenuItemData["icon"], action: object | null): MenuItemData {
    return {
        key,
        label,
        icon,
        action: action as MenuActionData | null,
        items: [],
        disabledReason: null,
        dangerous: false,
        shortcut: null,
        display: null,
    };
}

function pageAction(label: string, href: string, method: "get" | "post"): object {
    return {
        type: "page",
        page: {
            label,
            href,
            icon: null,
            dialog: null,
            isDrafted: false,
            options: [],
            optionsLabel: null,
            only: [],
            method,
            confirm: null,
            isDownload: false,
            isDangerous: false,
            disabledReason: null,
            key: href,
        },
    };
}

export const shell: ShellData = {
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
    pagesLabel: "Pages",
    ownerLabel: "Owner",
    memberLabel: "Folder member",
    reconnecting: "Reconnecting…",
    retry: "Retry",
    journalMenu: {
        key: "journal",
        subject: "installation",
        groups: [
            {
                key: "pages",
                items: [
                    menuItem("/settings", "Settings", "settings", pageAction("Settings", "/settings", "get")),
                    menuItem("/users", "Users", "user", pageAction("Users", "/users", "get")),
                ],
            },
            {
                key: "browser",
                items: [
                    {
                        ...menuItem("appearance", "Appearance", "appearance", null),
                        items: [
                            menuItem("scheme-system", "System", "monitor", { type: "appearance", scheme: "system" }),
                            menuItem("scheme-light", "Light", "sun", { type: "appearance", scheme: "light" }),
                            menuItem("scheme-dark", "Dark", "moon", { type: "appearance", scheme: "dark" }),
                        ],
                    },
                    menuItem("full-screen", "Full screen", "wide", { type: "full-screen" }),
                    menuItem("keyboard-help", "Keyboard shortcuts", "keyboard", { type: "keyboard-help" }),
                ],
            },
            {
                key: "viewer",
                items: [menuItem("sign-out", "Sign out", "sign-out", pageAction("Sign out", "/logout", "post"))],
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
    projectFolders: [],
};
