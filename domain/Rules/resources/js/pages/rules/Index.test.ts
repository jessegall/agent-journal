// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout, readerPage } from "@shared/listPageTesting";
import Index from "./Index.vue";
import type { RuleView } from "@generated/types/rules";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    Form: { template: "<form><slot :processing='false' /></form>" },
    router: { get: () => undefined, on: () => () => undefined },
}));

const proposed: RuleView = { reader: readerPage("Rule 4"), id: "r1", number: 4, text: "Keep the desk tidy", status: "proposed", canReview: true };
const row = { key: "r1", label: "Keep the desk tidy", line: "Rule 4 · Proposed", href: "/rules?rule=r1", icon: null, mark: null, markLabel: null };
const start = { icon: "rules", title: "Rules", text: "Choose one to read it." } as const;

describe("the Rules page", () => {
    it("draws the rules its page object lays out, the reader start while none is chosen", () => {
        const view = mount(Index, { props: { layout: listPageLayout({ rows: [row], start }), selected: undefined, missing: undefined } });

        expect(view.get("[data-list-page-row]").attributes("href")).toBe("/rules?rule=r1");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("reads the chosen rule with Deny and Approve while it waits for review", () => {
        const layout = listPageLayout({ rows: [row], selectedKey: "r1", start });
        const view = mount(Index, { props: { layout, selected: proposed, missing: undefined } });

        expect(view.get("[data-rule-reader]").text()).toContain("Rule 4");
        expect(view.get("[data-rule-review]").text()).toContain("Approve");
    });

    it("says so when the chosen rule is gone", () => {
        const missing = { icon: "rules", title: "This rule does not exist.", text: "Choose another." } as const;
        const view = mount(Index, { props: { layout: listPageLayout({ start }), selected: undefined, missing } });

        expect(view.text()).toContain(missing.title);
    });
});
