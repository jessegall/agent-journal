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

const card = (number: string, title: string) => ({ id: `id-${number}`, number, title, abstract: "About it", attention: "active" as const, ownerKey: "local" });
const filters = { attention: "active" as const, page: 1, perPage: 50, query: null, revisions: false, after: null };

describe("the Documents page", () => {
  it("lists documents and reports, each linking to its own page", () => {
    const view = mount(Index, {
      props: {
        filters,
        type: "all" as const,
        documents: { rows: [{ card: card("3", "Design"), project: null }], next: null },
        reports: { rows: [{ card: card("8", "Review"), project: null }], next: null },
        canDraft: false,
      },
    });

    expect(view.get("[data-library-row='doc-3']").text()).toContain("doc 3 · Design");
    expect(view.get("[data-library-row='report-8']").text()).toContain("report 8 · Review");
    expect(view.findAll("[data-library] a").map((link) => link.attributes("href"))).toContain("/documents/reports/8");
  });

  it("offers Show more for one type while there are more rows", () => {
    const view = mount(Index, {
      props: { filters, type: "doc" as const, documents: { rows: [{ card: card("3", "Design"), project: null }], next: "cursor-1" }, reports: null, canDraft: false },
    });

    expect(view.find("[data-show-more]").exists()).toBe(true);
  });
});
