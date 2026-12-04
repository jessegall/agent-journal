// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

import { shell } from "@components/shell/shellTesting";

const props = reactive<Record<string, unknown>>({
    shell,
    installation: { name: "Journal", version: "6", host: "journal.example.com", isHosted: true, isDevelopment: false },
});

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props, component: "Home" }),
    router: { on: () => () => undefined },
    Head: defineComponent({
        props: { title: { type: String, required: true } },
        setup: (head) => () => h("title", { "data-head": "" }, head.title),
    }),
}));
vi.mock("@/composables/protectedView", () => ({ isRevealed: () => true }));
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

vi.mock("@components/creation/GuidedChatDialog.vue", () => ({
    default: stub("GuidedChatDialog"),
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
vi.mock("@components/problems/ProblemConsole.vue", () => ({
    default: stub("ProblemConsole"),
}));

const { default: AppSidebarLayout } = await import("@layouts/AppSidebarLayout.vue");

describe("the shell layout", () => {
    it("gives the owner the problems console in the content column and no alert lines", () => {
        Object.assign(props, {
            viewer: { type: "owner", id: "owner" },
            problemSummary: { ownerId: "owner" },
        });

        const view = mount(AppSidebarLayout);

        expect(view.find('[data-stub="ProblemConsole"]').exists()).toBe(true);
        expect(view.find('[role="alert"]').exists()).toBe(false);
    });

    it("gives an inbox member no problems console", () => {
        Object.assign(props, {
            viewer: { type: "inbox-member", id: "sam" },
            problemSummary: undefined,
        });

        expect(mount(AppSidebarLayout).find('[data-stub="ProblemConsole"]').exists()).toBe(false);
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
