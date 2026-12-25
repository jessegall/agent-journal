// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ListFiltersData, ListFrameData, ListResultsData, PageActionData } from "@/generated/types/core";
import ListPageHeader from "./ListPageHeader.vue";

const all = { label: "All", href: "?", isCurrent: true };
const open = { label: "Open", href: "?filter=open", isCurrent: false };
const release = { label: "Release", href: "?chat=release", isCurrent: false };

function header({
    choices = [],
    groups = [],
    isBlank = false,
    pendingAction = null,
}: Partial<Pick<ListFiltersData, "choices" | "groups">> & {
    isBlank?: boolean;
    pendingAction?: PageActionData | null;
} = {}) {
    return mount(ListPageHeader, {
        props: {
            frame: { title: "Automations", actions: { secondary: [] } } as unknown as ListFrameData,
            results: { total: 2, isBlank } as unknown as ListResultsData,
            listSearch: null,
            filters: {
                choices,
                groups,
                listHref: "/automations",
                search: null,
                noneHere: null,
                filterLabel: "Filter",
                removeLabel: "Remove filter",
                clearHref: "?",
                owners: null,
            },
            filteringOnly: [],
            menuMark: "page",
            searchWords: "",
            pendingAction,
        },
        global: {
            stubs: {
                PagesButton: true,
                PageActionButton: {
                    props: ["action"],
                    template: "<i>{{ action.label }}</i>",
                },
            },
        },
    });
}

describe("ListPageHeader", () => {
    it("shows a filter menu for main choices alone", () => {
        const view = header({ choices: [all, open] });

        expect(view.find("[data-page-filters]").exists()).toBe(true);
    });

    it("shows a filter menu for a group with choices even without main choices", () => {
        const view = header({ groups: [{ title: "Chat", choices: [all, release] }] });

        expect(view.find("[data-page-filters]").exists()).toBe(true);
    });

    it("hides the filter menu when every set of choices has at most one entry", () => {
        const view = header({
            choices: [all],
            groups: [
                { title: "Chat", choices: [all] },
                { title: "Maker", choices: [] },
            ],
        });

        expect(view.find("[data-page-filters]").exists()).toBe(false);
    });

    it("keeps the filter menu hidden on a blank list", () => {
        const view = header({
            choices: [all, open],
            groups: [{ title: "Chat", choices: [all, release] }],
            isBlank: true,
        });

        expect(view.find("[data-page-filters]").exists()).toBe(false);
    });

    it("draws the pending action only while there is one", async () => {
        const view = header({
            pendingAction: {
                label: "Publish to 2 agents",
                dialog: { key: "publishing.review" },
            } as unknown as PageActionData,
        });

        expect(view.get("[data-pending-action]").text()).toBe("Publish to 2 agents");

        await view.setProps({ pendingAction: null });

        expect(view.find("[data-pending-action]").exists()).toBe(false);
    });
});
