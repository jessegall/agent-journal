// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

import { shell } from "@components/shell/shell.fixture";

const props = reactive<Record<string, unknown>>({
    shell,
    installation: { name: "Journal", version: "6", host: "journal.example.com", isHosted: true, isDevelopment: false },
});

vi.mock("@inertiajs/vue3", async () => ({
    useHttp: (await import("@shared/testing/inertiaForms")).standInHttp(),
    usePage: () => ({ props, component: "Home" }),
    router: { on: () => () => undefined },
    Head: defineComponent({
        props: { title: { type: String, required: true } },
        setup: (head) => () => h("title", { "data-head": "" }, head.title),
    }),
}));
vi.mock("@/composables/useLiveConnection", () => ({
    liveStage: "subscribed",
    retryLiveConnection: vi.fn(),
    useLiveConnection: vi.fn(),
}));
vi.mock("@/composables/usePresenceHeartbeat", () => ({
    usePresenceHeartbeat: vi.fn(),
}));

function stub(name: string) {
    return defineComponent({
        name,
        setup:
            (_, { attrs }) =>
            () =>
                h("div", { "data-stub": name, ...attrs }),
    });
}

vi.mock("@components/creation/GuidedCreationDialog.vue", () => ({
    default: stub("GuidedCreationDialog"),
}));
vi.mock("@components/shell/CommandPalette.vue", () => ({
    default: stub("CommandPalette"),
}));
vi.mock("@components/shell/KeyboardHelp.vue", () => ({
    default: stub("KeyboardHelp"),
}));
vi.mock("@components/shell/AppSidebar.vue", () => ({
    default: stub("AppSidebar"),
}));
vi.mock("@components/shell/AppTopbar.vue", () => ({
    default: stub("AppTopbar"),
}));
vi.mock("@components/shell/ToastRegion.vue", () => ({
    default: stub("ToastRegion"),
}));
vi.mock("@layouts/shellSections", () => ({ shellSections: [stub("ShellSection")] }));

const { default: AppSidebarLayout } = await import("@layouts/AppSidebarLayout.vue");

describe("the shell layout", () => {
    it("mounts every domain's shell section in the content column and no alert lines", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" } });

        const view = mount(AppSidebarLayout);

        expect(view.find('[data-stub="ShellSection"]').exists()).toBe(true);
        expect(view.find('[role="alert"]').exists()).toBe(false);
    });

    it("gives the browser tab the registered page title, and follows it to the next page", async () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" }, title: "Accounts" });
        const view = mount(AppSidebarLayout);

        expect(view.get("[data-head]").text()).toBe("Accounts - Journal");

        props.title = "Profiles";
        await view.vm.$nextTick();
        expect(view.get("[data-head]").text()).toBe("Profiles - Journal");
    });

    it("gives the tab no component name when the page has no registered title", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" }, title: undefined });

        expect(mount(AppSidebarLayout).find("[data-head]").exists()).toBe(false);
    });
});
