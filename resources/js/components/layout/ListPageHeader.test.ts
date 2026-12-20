// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ListFiltersData, ListFrameData, ListResultsData, PageActionData } from "@/generated/types/core";
import ListPageHeader from "./ListPageHeader.vue";

describe("ListPageHeader", () => {
    it("draws the pending action only while there is one", async () => {
        const view = mount(ListPageHeader, {
            props: {
                frame: {
                    title: "Skills",
                    actions: { secondary: [] },
                } as unknown as ListFrameData,
                results: { total: 2 } as unknown as ListResultsData,
                listSearch: null,
                filters: { choices: [] } as unknown as ListFiltersData,
                filteringOnly: [],
                menuMark: "page",
                searchWords: "",
                pendingAction: {
                    label: "Publish to 2 agents",
                    dialog: { key: "publishing.review" },
                } as unknown as PageActionData,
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

        expect(view.get("[data-pending-action]").text()).toBe("Publish to 2 agents");

        await view.setProps({ pendingAction: null });

        expect(view.find("[data-pending-action]").exists()).toBe(false);
    });
});
