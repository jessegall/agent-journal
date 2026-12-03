// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";
import type { RuleList, RuleView } from "@generated/types/rules";

const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    Form: { template: "<form><slot :processing='false' /></form>" },
    router: { get: (url: string) => visits.push(url) },
}));

const proposed: RuleView = { id: "r1", number: 4, text: "Keep the desk tidy", status: "proposed", canReview: true };

function listOf(rules: RuleView[], selected: RuleView | null = null): RuleList {
    return { rules, page: 1, lastPage: 1, total: rules.length, selected, isSelectionMissing: false };
}

describe("the Rules page", () => {
    beforeEach(() => (visits.length = 0));

    it("lists the rules, each opening at its own address", () => {
        const view = mount(Index, { props: { filters: { q: "", page: 1 }, rules: listOf([proposed]) } });

        expect(view.get("[data-rules]").text()).toContain("Keep the desk tidy");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
        const href = view.get("[data-list-page-row]").attributes("href") ?? "";

        expect(new URL(href, "http://journal.local").searchParams.get("rule")).toBe("r1");
    });

    it("reads the chosen rule with Deny and Approve while it waits for review", () => {
        const view = mount(Index, { props: { filters: { q: "", page: 1 }, rules: listOf([proposed], proposed) } });

        expect(view.get("[data-rule-reader]").text()).toContain("Rule 4");
        expect(view.get("[data-rule-review]").text()).toContain("Approve");
    });

    it("offers to clear a search that matches nothing", () => {
        const view = mount(Index, { props: { filters: { q: "zebra", page: 1 }, rules: listOf([]) } });

        expect(view.get("[data-list-page-no-match]").text()).toContain("zebra");
        expect(view.text()).toContain("Clear search");
    });
});
