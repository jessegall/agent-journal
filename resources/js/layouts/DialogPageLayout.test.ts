// @vitest-environment happy-dom
import { mount, shallowMount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { type Component, defineAsyncComponent, defineComponent, nextTick } from "vue";
import { dialogBackdrop } from "@shared/dialogPage";

const visits: { url: string; options: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { visit: (url: string, options: Record<string, unknown>) => visits.push({ url, options }) },
}));

let body: Component = defineComponent({ template: "<div data-body />" });

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: () => body,
}));

const { default: DialogPageLayout } = await import("./DialogPageLayout.vue");

const DIALOG = {
    title: "Add a project",
    closeHref: "/projects",
    closeValues: { project: "01p" },
    loadingLabel: "Loading",
};
const BODY = { owner: "Projects", path: "components/project/AddProjectChoice" };

function layout() {
    return shallowMount(DialogPageLayout, { props: { dialog: DIALOG, body: BODY, pageProps: {} } });
}

beforeEach(() => {
    body = defineComponent({ template: "<div data-body />" });
    visits.splice(0);
    dialogBackdrop.value = null;
});

it("closes back to the page it was opened from, with the values the dialog gives it", () => {
    dialogBackdrop.value = { component: defineComponent({ template: "<div />" }), props: {}, url: "/notes/new" };

    layout().getComponent({ name: "Dialog" }).vm.$emit("close");

    expect(visits).toEqual([{ url: "/notes/new", options: { data: { project: "01p" } } }]);
});

it("closes by itself onto a page that takes the project it made", () => {
    const page = defineComponent({ template: "<div />" });

    dialogBackdrop.value = { component: page, props: { dialogValues: ["project"] }, url: "/notes/new" };

    layout();

    expect(visits).toEqual([{ url: "/notes/new", options: { data: { project: "01p" } } }]);
});

it("stays open over a page that takes none of its values", () => {
    const page = defineComponent({ template: "<div />" });

    dialogBackdrop.value = { component: page, props: { dialogValues: ["account"] }, url: "/notes/new" };

    layout();

    expect(visits).toEqual([]);
});

it("closes to its own address when it was opened on its own", () => {
    layout().getComponent({ name: "Dialog" }).vm.$emit("close");

    expect(visits[0]?.url).toBe("/projects");
});

it("shows the spinner at once while its body loads, outside the content that waits for the height, then the body", async () => {
    body = defineAsyncComponent(() => new Promise<Component>(() => undefined));

    const loading = framed();

    await nextTick();

    expect(loading.find("[data-dialog-loading]").exists()).toBe(true);
    expect(loading.find("[data-settled-content] [data-dialog-loading]").exists()).toBe(false);

    body = defineComponent({ template: "<div data-body />" });

    const loaded = framed();

    await nextTick();

    expect(loaded.find("[data-dialog-loading]").exists()).toBe(false);
    expect(loaded.find("[data-body]").exists()).toBe(true);
});

function framed() {
    const stubs = { Dialog: { template: "<div><slot /></div>" } };

    return mount(DialogPageLayout, { props: { dialog: DIALOG, body: BODY, pageProps: {} }, global: { stubs } });
}
