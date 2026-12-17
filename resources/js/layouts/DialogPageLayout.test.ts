// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent } from "vue";
import { dialogBackdrop } from "@shared/dialogPage";

const visits: { url: string; options: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { visit: (url: string, options: Record<string, unknown>) => visits.push({ url, options }) },
}));

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: () => defineComponent({ template: "<div />" }),
}));

const { default: DialogPageLayout } = await import("./DialogPageLayout.vue");

const DIALOG = { title: "Add a project", closeHref: "/projects", closeValues: { project: "01p" } };
const BODY = { owner: "Projects", path: "components/project/AddProjectChoice" };

function layout() {
    return shallowMount(DialogPageLayout, { props: { dialog: DIALOG, body: BODY, pageProps: {} } });
}

beforeEach(() => {
    visits.splice(0);
    dialogBackdrop.value = null;
});

it("closes back to the page it was opened from, with the values the dialog gives it", () => {
    dialogBackdrop.value = { component: defineComponent({ template: "<div />" }), props: {}, url: "/chats/new" };

    layout().getComponent({ name: "Dialog" }).vm.$emit("close");

    expect(visits).toEqual([{ url: "/chats/new", options: { data: { project: "01p" } } }]);
});

it("closes to its own address when it was opened on its own", () => {
    layout().getComponent({ name: "Dialog" }).vm.$emit("close");

    expect(visits[0]?.url).toBe("/projects");
});
