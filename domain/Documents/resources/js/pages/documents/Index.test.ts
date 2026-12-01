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
    it("lists, counts and reads documents and reports in the same page", () => {
        const body = "Here is the report text.";
        const view = mount(Index, {
            props: {
                filters,
                type: "all" as const,
                documents: { rows: [{ card: card("3", "Design"), project: null }], next: null, total: 3 },
                reports: { rows: [{ card: card("8", "Review"), project: null }], next: null, total: 2 },
                canDraft: false,
                record: null,
                shown: {
                    ...card("8", "Review"),
                    body,
                    creatorType: "user",
                    creatorId: "user-1",
                    filedAt: "2026-11-30",
                },
            },
        });

        expect(view.get("[data-library-row='doc-3']").text()).toContain("doc 3 · Design");
        expect(view.get("[data-library-row='report-8']").text()).toContain("report 8 · Review");
        const href = view.get("[data-library] li:nth-child(2) a").attributes("href") ?? "";
        expect(new URL(href, "https://journal.example.com").searchParams.get("report")).toBe("8");
        expect(view.get("[data-library-reader]").text()).toContain(body);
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
                shown: null,
                record: null,
            },
        });

        expect(view.find("[data-show-more]").exists()).toBe(true);
    });
});
