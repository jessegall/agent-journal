// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Index from "./Index.vue";

vi.mock("@inertiajs/vue3", async () => {
    const { standInForm, standInHttp } = await import("@shared/testing/inertiaForms");

    return {
        useForm: standInForm([]),
        useHttp: standInHttp(),
        setLayoutProps: () => undefined,
        usePage: () => ({ props: { projects: [], selectedProject: null, viewer: { id: "user-1" } } }),
        Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
        router: { get: () => undefined, post: () => undefined, reload: () => undefined, on: () => () => undefined },
    };
});

const rows = [
    { key: "doc-3", label: "doc 3 · Design", line: "Global", href: "/documents/docs/3", icon: "document", mark: null, markLabel: null },
    { key: "report-8", label: "report 8 · Review", line: "Shop", href: "/documents/reports/8", icon: "file", mark: null, markLabel: null },
] as const;
const newReport = { label: "New report", icon: null, href: null, dialog: "report", options: [], isDrafted: false, optionsLabel: null, only: [] };
const newDocument = { label: "New document", icon: null, href: null, dialog: "document", options: [], isDrafted: false, optionsLabel: null, only: [] };
const actions = { primary: newDocument, secondary: [newReport], menu: [], menuLabel: "More actions" };
const field = { name: "title", label: "Title", isMultiline: false, options: [] };
const reportForm = {
    name: "report",
    title: "New report",
    url: "/documents/reports",
    fields: [field],
    sendLabel: "Create report",
    confirmation: "Report filed",
    draftNoun: null,
    guidedWay: "Write it with an agent",
    allowsGlobal: false,
};

describe("the Documents page", () => {
    it("draws the documents and reports its page object lays out, each at its own address", () => {
        const view = mount(Index, { props: { layout: listPageLayout({ items: [...rows], actions }) } });

        expect(view.get("[data-list-page-row='doc-3']").text()).toContain("Global");
        expect(view.get("[data-list-page-row='report-8']").attributes("href")).toBe("/documents/reports/8");
    });

    it("opens the report dialog from New report", async () => {
        const view = mount(Index, {
            attachTo: document.body,
            props: { layout: listPageLayout({ items: [...rows], actions, forms: [reportForm] }) },
        });

        await view.get("[data-page-action]").trigger("click");
        expect(document.body.textContent).toContain("Create report");
        view.unmount();
    });
});
