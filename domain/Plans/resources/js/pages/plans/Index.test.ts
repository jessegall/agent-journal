// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Index from "./Index.vue";
import PlanShow from "./partials/PlanShow.vue";
import type { PlanPageTargetData } from "@generated/types/plans";

vi.mock("@inertiajs/vue3", async () => {
    const { standInForm, standInHttp } = await import("@shared/testing/inertiaForms");

    return {
        useForm: standInForm([]),
        useHttp: standInHttp(),
        setLayoutProps: () => undefined,
        usePage: () => ({ props: { projects: [], selectedProject: null, viewer: { id: "user-1" } } }),
        Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
        router: { get: () => undefined, post: () => undefined, on: () => () => undefined },
    };
});

const provided = vi.hoisted(() => [] as string[]);

vi.mock("@shared/hostKey", async (original) => {
    const actual = await original<typeof import("@shared/hostKey")>();

    return {
        ...actual,
        provideHostKey: (propName: string) => {
            provided.push(propName);
            actual.provideHostKey(propName);
        },
    };
});

const row = { key: "7", label: "Plan 7 · Release", line: "Global · 2 of 5 tasks done", href: "/plans/7", icon: "plan", mark: null, markLabel: null } as const;
const planForm = {
    name: "plan",
    title: "New plan",
    url: "/plans/create",
    fields: [{ name: "title", label: "Title", isMultiline: false, options: [] }],
    sendLabel: "Create plan",
    confirmation: "Plan created",
    draftNoun: null,
    guidedWay: "Plan it with an agent",
    allowsGlobal: false,
};
const newPlan = { label: "New plan", icon: null, href: null, dialog: "plan", options: [], isDrafted: false, optionsLabel: null, only: [] };

describe("the Plans page", () => {
    it("draws the plans its page object lays out, and opens New plan as a dialog", async () => {
        const view = mount(Index, {
            attachTo: document.body,
            props: {
                layout: listPageLayout({ items: [row], actions: { primary: newPlan, secondary: [], menu: [], menuLabel: "More" }, forms: [planForm] }),
            },
        });

        expect(view.get("[data-plans] a").attributes("href")).toBe("/plans/7");
        await view.get("[data-page-primary]").trigger("click");
        expect(document.body.querySelector("[data-creation-form]")).not.toBeNull();
        view.unmount();
    });

    it("keeps the plan's tab reloading after a form on it sends", () => {
        const target = { card: { number: "7" }, tabs: [] } as unknown as PlanPageTargetData;
        const tabComponent = { owner: "Plans", path: "pages/plans/partials/PlanTasksTab" };

        mount(PlanShow, { props: { target, tab: "tasks", tabComponent }, global: { stubs: { ShareButton: true } } });

        // A form on the Tasks tab, such as Start plan, reloads the tab after it sends, so the plan's new state shows.
        expect(provided).toContain("outline");
    });
});
