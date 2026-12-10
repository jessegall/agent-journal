// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout, readerPage } from "@layouts/listPage.fixture";
import Index from "./Index.vue";
import RuleReader from "./partials/RuleReader.vue";
import type { RuleView } from "@generated/types/rules";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    Form: { template: "<form><slot :processing='false' /></form>" },
    router: { get: () => undefined, on: () => () => undefined },
}));

const proposed: RuleView = { reader: readerPage("Rule 4"), id: "r1", number: 4, text: "Keep the service tidy", status: "proposed", canReview: true };
const row = { key: "r1", label: "Keep the service tidy", line: "Rule 4 · Proposed", href: "/rules/r1", icon: null, mark: null, markLabel: null };
const start = { icon: "rules", title: "Rules", text: "Choose one to read it." } as const;

describe("the Rules pages", () => {
    it("draws the rules its page object lays out, the reader start while none is chosen", () => {
        const view = mount(Index, { props: listPageLayout({ items: [row], start }) });

        expect(view.get("[data-list-page-row]").attributes("href")).toBe("/rules/r1");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("reads the chosen rule with Deny and Approve while it waits for review", () => {
        const view = mount(RuleReader, { props: { target: proposed, frame: listPageLayout({ start }).frame } });

        expect(view.get("[data-rule-reader]").text()).toContain("Rule 4");
        expect(view.get("[data-rule-review]").text()).toContain("Approve");
    });


    it("shows the page's notice when the chosen rule is gone", () => {
        const gone = { icon: "rules", title: "This rule does not exist.", text: "Choose another." } as const;
        const view = mount(RuleReader, { props: { frame: listPageLayout({ start: gone }).frame } });

        expect(view.text()).toContain(gone.title);
        expect(view.find("[data-rule-reader]").exists()).toBe(false);
    });
});
