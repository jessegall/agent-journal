// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

import { pageBefore } from "@shared/pageBefore";
import { shell } from "@shared/testing/shellTesting";

const props = reactive<Record<string, unknown>>({
    shell,
    installation: {
        name: "Journal",
        version: "6",
        versionLabel: "Version 6",
        host: "journal.example.com",
        isHosted: true,
        isDevelopment: false,
    },
});

const openPage = reactive({ props, component: "Home" });

vi.mock("@inertiajs/vue3", async () => ({
    useHttp: (await import("@shared/testing/inertiaForms")).standInHttp(),
    usePage: () => openPage,
    useProp: () => ({ value: { value: null } }),
    usePoll: () => ({ start: () => undefined, stop: () => undefined }),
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

vi.mock("@components/shell/DialogPageBackdrop.vue", () => ({
    default: stub("DialogPageBackdrop"),
}));
vi.mock("@components/shell/KeyboardHelp.vue", () => ({
    default: stub("KeyboardHelp"),
}));
vi.mock("@components/shell/AppSidebar.vue", () => ({
    default: stub("AppSidebar"),
}));
vi.mock("@components/shell/Spotlight.vue", () => ({
    default: stub("Spotlight"),
}));
vi.mock("@components/shell/AppTopbar.vue", () => ({
    default: stub("AppTopbar"),
}));

const { default: AppSidebarLayout } = await import("@layouts/AppSidebarLayout.vue");
const { useFullScreen } = await import("@shared/fullScreen");

describe("the shell layout", () => {
    it("leaves the rail out of sight in full screen, without making it anew", async () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" } });
        const view = mount(AppSidebarLayout, { attachTo: document.body });
        const rail = view.get("[data-shell-rail]").element as HTMLElement;
        const sidebar = view.get('[data-stub="AppSidebar"]').element;

        useFullScreen().enterFullScreen();
        await view.vm.$nextTick();
        expect(rail.style.display).toBe("none");

        useFullScreen().leaveFullScreen();
        await view.vm.$nextTick();
        expect(rail.style.display).toBe("");
        expect(view.get('[data-stub="AppSidebar"]').element).toBe(sidebar);
        view.unmount();
    });

    it("starts with a button that puts the focus past the sidebar, in the page", async () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" } });

        const view = mount(AppSidebarLayout, { attachTo: document.body });

        await view.get("[data-skip-to-page]").trigger("click");
        expect(document.activeElement).toBe(view.get("main").element);
        view.unmount();
    });

    it("mounts the Spotlight beside the page and shows no alert lines", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" } });

        const view = mount(AppSidebarLayout);

        expect(view.find('[data-stub="Spotlight"]').exists()).toBe(true);
        expect(view.find('[role="alert"]').exists()).toBe(false);
    });

    it("draws no menu and no frame of its own in a frame over another page", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" } });
        const parent = vi.spyOn(window, "parent", "get").mockReturnValue({} as Window);
        window.name = "journal-overlay";

        const view = mount(AppSidebarLayout);

        expect(view.find('[data-stub="AppSidebar"]').exists()).toBe(false);
        expect(view.find('[data-stub="Spotlight"]').exists()).toBe(false);

        window.name = "";
        parent.mockRestore();
    });

    it("shows the chosen dark scheme on a page without the sidebar too", () => {
        Object.assign(props, { isFullScreen: true });
        localStorage.setItem("appearance", "dark");

        mount(AppSidebarLayout);

        expect(document.documentElement.classList.contains("dark")).toBe(true);

        localStorage.removeItem("appearance");
        Object.assign(props, { isFullScreen: false });
    });

    it("gives the browser tab the registered page title, and follows it to the next page", async () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" }, title: "Accounts" });
        const view = mount(AppSidebarLayout);

        expect(view.get("[data-head]").text()).toBe("Accounts - Journal");

        props.title = "Agents";
        await view.vm.$nextTick();
        expect(view.get("[data-head]").text()).toBe("Agents - Journal");
    });

    it("gives the tab no component name when the page has no registered title", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" }, title: undefined });

        expect(mount(AppSidebarLayout).find("[data-head]").exists()).toBe(false);
    });

    it("leaves the whole screen to a page that asks for it, and keeps the page before as the way back", async () => {
        Object.assign(props, { title: "Automations", isFullScreen: false });
        const view = mount(AppSidebarLayout);

        expect(view.find('[data-stub="AppSidebar"]').exists()).toBe(true);

        Object.assign(props, { title: "Checks", isFullScreen: true });
        await view.vm.$nextTick();

        expect(view.find('[data-stub="AppSidebar"]').exists()).toBe(false);
        expect(pageBefore()?.label).toBe("Automations");

        Object.assign(props, { isFullScreen: false });
    });

    it("never leads back to a page that was not there", async () => {
        Object.assign(props, { title: "Automations" });
        const view = mount(AppSidebarLayout);

        Object.assign(props, { title: "Not found" });
        openPage.component = "errors/NotFound";
        await view.vm.$nextTick();

        expect(pageBefore()?.label).toBe("Automations");

        openPage.component = "Home";
    });
});
