// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    usePage: () => ({ props: { projects: [], selectedProject: null, viewer: { id: "user-1" } } }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, post: () => undefined, reload: () => undefined, on: () => () => undefined },
}));

const card = (number: string, title: string) => ({
    id: `id-${number}`,
    number,
    title,
    abstract: "About it",
    attention: "active" as const,
    ownerKey: "local",
});
const filters = { attention: "active" as const, page: 1, perPage: 50, query: null, revisions: false, after: null };

describe("the Documents page", () => {
    it("lists and counts documents and reports with their project, each opening at its own address with only chosen filters", () => {
        const view = mount(Index, {
            props: {
                filters: { ...filters, query: "design" },
                type: "all" as const,
                documents: { rows: [{ card: card("3", "Design"), project: null }], next: null, total: 3 },
                reports: { rows: [{ card: card("8", "Review"), project: "Shop" }], next: null, total: 2 },
                canDraft: false,
                record: null,
            },
        });

        expect(view.get("[data-list-page-row='doc-3']").text()).toContain("doc 3 · Design");
        expect(view.get("[data-list-page-row='report-8']").text()).toContain("report 8 · Review");
        expect(view.get("[data-list-page-row='doc-3']").text()).toContain("Global");
        expect(view.get("[data-list-page-row='report-8']").text()).toContain("Shop");
        expect(view.find("[data-document-actions]").exists()).toBe(false);
        const href = view.get("[data-library] li:nth-child(2) a").attributes("href") ?? "";
        const address = new URL(href, "https://journal.example.com");
        expect([address.pathname, [...address.searchParams.keys()]]).toEqual(["/documents/reports/8", ["query"]]);
        expect(view.get("header .tabular-nums").text()).toBe("5");
        expect(view.find('[aria-label="Search documents"]').exists()).toBe(false);
    });

    it("offers Show more for one type while there are more rows", () => {
        const view = mount(Index, {
            props: {
                filters,
                type: "doc" as const,
                documents: { rows: [{ card: card("3", "Design"), project: null }], next: "cursor-1", total: 2 },
                reports: null,
                canDraft: false,
                record: null,
            },
        });

        expect(view.find("[data-list-page-more]").exists()).toBe(true);
    });
});
